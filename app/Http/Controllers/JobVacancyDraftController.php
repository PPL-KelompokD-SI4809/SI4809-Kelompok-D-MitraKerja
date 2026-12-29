<?php

namespace App\Http\Controllers;

use App\Enums\EmploymentType;
use App\Enums\WorkArrangement;
use App\Models\JobVacancy;
use App\Notifications\RecruitmentNotification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class JobVacancyDraftController extends Controller
{
    public function pageIndex(Request $request): View
    {
        $drafts = $this->ownedDrafts($request)->latest('id')->get();

        return view('employer.drafts.index', compact('drafts'));
    }

    public function create(): View
    {
        return view('employer.drafts.form', ['vacancy' => new JobVacancy]);
    }

    public function edit(Request $request, int $id): View
    {
        return view('employer.drafts.form', ['vacancy' => $this->ownedEditableVacancies($request)->findOrFail($id)]);
    }

    public function storePage(Request $request): RedirectResponse
    {
        $this->prepareSkills($request);
        $data = $this->validatedData($request, complete: true);

        try {
            $vacancy = $this->saveDraft($request, $data);
        } catch (Throwable $exception) {
            report($exception);

            return back()->withInput()->with('error', 'Draft gagal disimpan. Silakan coba kembali.');
        }

        return redirect()->route('employer.drafts.edit', $vacancy->id)->with('success', 'Draft lowongan berhasil disimpan.');
    }

    public function updatePage(Request $request, int $id): RedirectResponse
    {
        $this->ownedEditableVacancies($request)->findOrFail($id);
        $this->prepareSkills($request);
        $data = $this->validatedData($request, complete: true);

        try {
            $vacancy = DB::transaction(function () use ($request, $id, $data): JobVacancy {
                $vacancy = $this->ownedEditableVacancies($request)->lockForUpdate()->findOrFail($id);
                $vacancy->fill($data);

                if ($vacancy->status === JobVacancy::STATUS_NEEDS_REVISION && $request->input('submit_action') === 'resubmit') {
                    $vacancy->status = JobVacancy::STATUS_PENDING_VERIFICATION;
                    $vacancy->decision_note = null;
                    $vacancy->reviewed_by = null;
                    $vacancy->reviewed_at = null;
                }

                $vacancy->save();
                if ($vacancy->wasChanged('status') && $vacancy->isPendingVerification()) {
                    $request->user()->notifyNow(RecruitmentNotification::vacancySubmitted($vacancy, resubmitted: true));
                }

                return $vacancy;
            }, 3);
        } catch (QueryException $exception) {
            report($exception);

            return back()->withInput()->with('error', 'Perubahan draft gagal disimpan. Silakan coba kembali.');
        }

        if ($vacancy->isPendingVerification()) {
            return redirect()->route('kelola-lowongan.show', $vacancy->id)
                ->with('success', 'Perbaikan lowongan berhasil disimpan dan diajukan ulang untuk verifikasi admin.');
        }

        $message = $vacancy->status === JobVacancy::STATUS_NEEDS_REVISION
            ? 'Perubahan perbaikan berhasil disimpan.'
            : 'Perubahan draft berhasil disimpan.';

        return redirect()->route('employer.drafts.edit', $id)->with('success', $message);
    }

    public function destroyPage(Request $request, int $id): RedirectResponse
    {
        try {
            DB::transaction(fn () => $this->ownedDrafts($request)->lockForUpdate()->findOrFail($id)->delete(), 3);
        } catch (QueryException $exception) {
            report($exception);

            return redirect()->route('employer.drafts.index')
                ->with('error', 'Draft gagal dihapus. Silakan coba kembali.');
        }

        return redirect()->route('employer.drafts.index')->with('success', 'Draft lowongan berhasil dihapus.');
    }

    public function submit(Request $request, string $id): RedirectResponse
    {
        try {
            $submitted = DB::transaction(function () use ($request, $id): bool {
                $vacancy = $this->ownedVacancies($request)->lockForUpdate()->findOrFail($id);

                if ($vacancy->isPendingVerification()) {
                    return false;
                }

                abort_unless($vacancy->status === JobVacancy::STATUS_DRAFT, 409, 'Hanya lowongan berstatus draft yang dapat diajukan.');

                $data = Arr::except($vacancy->attributesToArray(), ['employer_id', 'status']);
                $data['experience_requirements'] ??= [
                    ['field' => $vacancy->experience_field, 'months' => $vacancy->experience_months],
                ];

                Validator::make(
                    $data,
                    $this->completeRules($data['languages'] ?? null),
                    $this->workTypeMessages() + [
                        'required' => 'Kolom :attribute wajib diisi.',
                        'language_levels.required' => 'Pilih tingkat kemampuan untuk setiap bahasa.',
                        'language_levels.size' => 'Pilih tingkat kemampuan untuk setiap bahasa.',
                    ],
                    [
                        'position' => 'posisi pekerjaan',
                        'location' => 'lokasi kerja',
                        'description' => 'deskripsi pekerjaan',
                        'required_skills' => 'keterampilan wajib',
                        'languages' => 'bahasa',
                        'language_levels.*' => 'tingkat kemampuan bahasa',
                        'experience_requirements' => 'pengalaman kerja',
                        'experience_requirements.*.field' => 'pengalaman yang relevan',
                        'experience_requirements.*.months' => 'minimal pengalaman',
                        'education_level' => 'pendidikan minimal',
                        'education_field' => 'bidang pendidikan',
                    ],
                )->validate();

                $vacancy->status = JobVacancy::STATUS_PENDING_VERIFICATION;
                $vacancy->save();
                $request->user()->notifyNow(RecruitmentNotification::vacancySubmitted($vacancy));

                return true;
            }, 3);
        } catch (ValidationException $exception) {
            throw $exception->redirectTo(route('employer.drafts.edit', $id));
        }

        return redirect()->route('kelola-lowongan.show', $id)->with(
            'vacancy_submission_status',
            $submitted
                ? 'Lowongan berhasil diajukan untuk verifikasi.'
                : 'Lowongan sudah diajukan dan sedang menunggu verifikasi.',
        );
    }

    public function index(Request $request): JsonResponse
    {
        return response()->json($this->ownedDrafts($request)->latest('id')->get());
    }

    public function store(Request $request): JsonResponse
    {
        return response()->json($this->saveDraft($request, $this->validatedData($request)), 201);
    }

    private function saveDraft(Request $request, array $data): JobVacancy
    {
        $vacancy = new JobVacancy($data);
        $vacancy->employer_id = $request->user()->id;
        $vacancy->status = JobVacancy::STATUS_DRAFT;
        $vacancy->save();

        return $vacancy;
    }

    public function show(Request $request, int $id): JsonResponse
    {
        return response()->json($this->ownedDrafts($request)->findOrFail($id));
    }

    public function update(Request $request, int $id): JsonResponse
    {
        return response()->json($this->updateDraft($request, $id));
    }

    private function updateDraft(Request $request, int $id): JobVacancy
    {
        return DB::transaction(function () use ($request, $id): JobVacancy {
            $vacancy = $this->ownedDrafts($request)->lockForUpdate()->findOrFail($id);
            $vacancy->fill($this->validatedData($request));
            $vacancy->save();

            return $vacancy;
        }, 3);
    }

    /** @return Builder<JobVacancy> */
    private function ownedDrafts(Request $request): Builder
    {
        return $this->ownedVacancies($request)->where('status', JobVacancy::STATUS_DRAFT);
    }

    /** @return Builder<JobVacancy> */
    private function ownedEditableVacancies(Request $request): Builder
    {
        return $this->ownedVacancies($request)->whereIn('status', [JobVacancy::STATUS_DRAFT, JobVacancy::STATUS_NEEDS_REVISION]);
    }

    /** @return Builder<JobVacancy> */
    private function ownedVacancies(Request $request): Builder
    {
        return JobVacancy::query()->where('employer_id', $request->user()->id);
    }

    private function validatedData(Request $request, bool $complete = false): array
    {
        return $request->validate(
            $complete ? $this->completeRules($request->input('languages')) : $this->draftRules(),
            $this->workTypeMessages(),
        );
    }

    private function draftRules(): array
    {
        return [
            'position' => ['sometimes', 'nullable', 'string', 'max:255'],
            'description' => ['sometimes', 'nullable', 'string', 'max:10000'],
            'location' => ['sometimes', 'nullable', 'string', 'max:255'],
            'requirements' => ['sometimes', 'nullable', 'string', 'max:10000'],
            'qualifications' => ['sometimes', 'nullable', 'string', 'max:10000'],
            'required_skills' => ['sometimes', 'nullable', 'array', 'max:30'],
            'required_skills.*' => ['required', 'string', 'max:100'],
            'preferred_skills' => ['sometimes', 'nullable', 'array', 'max:30'],
            'preferred_skills.*' => ['required', 'string', 'max:100'],
            'languages' => ['sometimes', 'nullable', 'array', 'max:30'],
            'languages.*' => ['required', 'string', 'max:100'],
            'language_levels' => ['sometimes', 'nullable', 'array', 'max:30'],
            'language_levels.*' => ['nullable', 'in:Dasar,Menengah,Mahir,Penutur asli atau bilingual'],
            'experience_months' => ['sometimes', 'nullable', 'integer', 'min:0', 'max:600'],
            'experience_field' => ['sometimes', 'nullable', 'string', 'max:255'],
            'experience_requirements' => ['sometimes', 'nullable', 'array', 'max:30'],
            'experience_requirements.*.field' => ['required', 'string', 'max:255'],
            'experience_requirements.*.months' => ['required', 'integer', 'min:0', 'max:600'],
            'education_level' => ['sometimes', 'nullable', 'in:SMA/SMK,Diploma,S1,S2,S3'],
            'education_field' => ['sometimes', 'nullable', 'string', 'max:255'],
            'employment_type' => ['sometimes', 'nullable', 'string', Rule::in(EmploymentType::values())],
            'work_arrangement' => ['sometimes', 'nullable', 'string', Rule::in(WorkArrangement::values())],
            'employer_id' => ['prohibited'],
            'status' => ['prohibited'],
        ];
    }

    private function prepareSkills(Request $request): void
    {
        foreach (['required_skills', 'preferred_skills', 'languages'] as $field) {
            if ($request->has($field) && is_string($request->input($field))) {
                $request->merge([$field => array_values(array_filter(array_map('trim', explode(',', $request->input($field))), fn ($skill) => $skill !== ''))]);
            }
        }
    }

    private function completeRules(mixed $languages): array
    {
        $rules = $this->draftRules();
        foreach ([
            'position', 'location', 'employment_type', 'work_arrangement', 'description', 'required_skills',
            'languages', 'language_levels', 'language_levels.*', 'experience_requirements', 'education_level', 'education_field',
        ] as $field) {
            $rules[$field] = [
                'required',
                ...array_filter($rules[$field], fn ($rule) => ! in_array($rule, ['sometimes', 'nullable'], true)),
            ];
        }
        $rules['language_levels'][] = 'size:'.count(is_array($languages) ? $languages : []);

        return $rules;
    }

    /**
     * Validation error messages for work type and arrangement selections.
     *
     * @return array<string, string>
     */
    private function workTypeMessages(): array
    {
        return [
            'employment_type.required' => 'Tipe pekerjaan wajib dipilih.',
            'employment_type.string' => 'Tipe pekerjaan harus berupa teks yang valid.',
            'employment_type.in' => 'Tipe pekerjaan yang dipilih tidak valid.',
            'work_arrangement.required' => 'Sistem kerja wajib dipilih.',
            'work_arrangement.string' => 'Sistem kerja harus berupa teks yang valid.',
            'work_arrangement.in' => 'Sistem kerja yang dipilih tidak valid.',
        ];
    }
}
