<?php

namespace App\Http\Controllers;

use App\Enums\EmploymentType;
use App\Enums\WorkArrangement;
use App\Models\JobVacancy;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

class JobVacancyDraftController extends Controller
{
    public function pageIndex(Request $request): View
    {
        $drafts = JobVacancy::where('employer_id', $request->user()->id)->where('status', 'draft')->latest('id')->get();

        return view('employer.drafts.index', compact('drafts'));
    }

    public function create(): View
    {
        return view('employer.drafts.form', ['vacancy' => new JobVacancy]);
    }

    public function edit(Request $request, int $id): View
    {
        return view('employer.drafts.form', ['vacancy' => $this->ownedEditableVacancy($request, $id)]);
    }

    public function storePage(Request $request): RedirectResponse
    {
        $this->prepareSkills($request);
        $this->validatePage($request);

        try {
            $vacancy = $this->saveDraft($request);
        } catch (Throwable $exception) {
            report($exception);

            return back()->withInput()->with('error', 'Draft gagal disimpan. Silakan coba kembali.');
        }

        return redirect()->route('employer.drafts.edit', $vacancy->id)->with('success', 'Draft lowongan berhasil disimpan.');
    }

    public function updatePage(Request $request, int $id): RedirectResponse
    {
        $vacancy = $this->ownedEditableVacancy($request, $id);
        $this->prepareSkills($request);
        $this->validatePage($request);
        $vacancy->fill($this->validatedData($request));

        if ($vacancy->status === JobVacancy::STATUS_NEEDS_REVISION && $request->input('submit_action') === 'resubmit') {
            $vacancy->status = JobVacancy::STATUS_PENDING_VERIFICATION;
            $vacancy->decision_note = null;
            $vacancy->reviewed_by = null;
            $vacancy->reviewed_at = null;
            $vacancy->save();

            return redirect()->route('kelola-lowongan.show', $vacancy->id)
                ->with('success', 'Perbaikan lowongan berhasil disimpan dan diajukan ulang untuk verifikasi admin.');
        }

        try {
            $vacancy->save();
        } catch (Throwable $exception) {
            report($exception);

            return back()->withInput()->with('error', 'Perubahan draft gagal disimpan. Silakan coba kembali.');
        }

        $message = $vacancy->status === JobVacancy::STATUS_NEEDS_REVISION
            ? 'Perubahan perbaikan berhasil disimpan.'
            : 'Perubahan draft berhasil disimpan.';

        return redirect()->route('employer.drafts.edit', $id)->with('success', $message);
    }

    public function destroyPage(Request $request, int $id): RedirectResponse
    {
        $vacancy = $this->ownedDraft($request, $id);

        try {
            $vacancy->delete();
        } catch (Throwable $exception) {
            report($exception);

            return redirect()->route('employer.drafts.index')
                ->with('error', 'Draft gagal dihapus. Silakan coba kembali.');
        }

        return redirect()->route('employer.drafts.index')->with('success', 'Draft lowongan berhasil dihapus.');
    }

    public function index(Request $request): JsonResponse
    {
        return response()->json(JobVacancy::where('employer_id', $request->user()->id)
            ->where('status', 'draft')->latest('id')->get());
    }

    public function store(Request $request): JsonResponse
    {
        return response()->json($this->saveDraft($request), 201);
    }

    private function saveDraft(Request $request): JobVacancy
    {
        $vacancy = new JobVacancy($this->validatedData($request));
        $vacancy->employer_id = $request->user()->id;
        $vacancy->status = 'draft';
        $vacancy->save();

        return $vacancy;
    }

    public function show(Request $request, int $id): JsonResponse
    {
        return response()->json($this->ownedDraft($request, $id));
    }

    public function update(Request $request, int $id): JsonResponse
    {
        return response()->json($this->updateDraft($request, $id));
    }

    private function updateDraft(Request $request, int $id): JobVacancy
    {
        $vacancy = $this->ownedDraft($request, $id);
        $vacancy->fill($this->validatedData($request));
        $vacancy->save();

        return $vacancy;
    }

    private function ownedDraft(Request $request, int $id): JobVacancy
    {
        return JobVacancy::where('employer_id', $request->user()->id)
            ->where('status', JobVacancy::STATUS_DRAFT)->findOrFail($id);
    }

    private function ownedEditableVacancy(Request $request, int $id): JobVacancy
    {
        return JobVacancy::where('employer_id', $request->user()->id)
            ->whereIn('status', [JobVacancy::STATUS_DRAFT, JobVacancy::STATUS_NEEDS_REVISION])
            ->findOrFail($id);
    }

    private function validatedData(Request $request): array
    {
        return $request->validate([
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
        ], $this->workTypeMessages());
    }

    private function prepareSkills(Request $request): void
    {
        foreach (['required_skills', 'preferred_skills', 'languages'] as $field) {
            if ($request->has($field) && is_string($request->input($field))) {
                $request->merge([$field => array_values(array_filter(array_map('trim', explode(',', $request->input($field))), fn ($skill) => $skill !== ''))]);
            }
        }
    }

    private function validatePage(Request $request): void
    {
        $request->validate([
            'position' => ['required', 'string', 'max:255'],
            'location' => ['required', 'string', 'max:255'],
            'employment_type' => ['required', 'string', Rule::in(EmploymentType::values())],
            'work_arrangement' => ['required', 'string', Rule::in(WorkArrangement::values())],
            'description' => ['required', 'string'],
            'required_skills' => ['required', 'array', 'min:1'],
            'languages' => ['required', 'array', 'min:1'],
            'language_levels' => ['required', 'array', 'size:'.count(is_array($request->input('languages')) ? $request->input('languages') : [])],
            'language_levels.*' => ['required', 'in:Dasar,Menengah,Mahir,Penutur asli atau bilingual'],
            'experience_requirements' => ['required', 'array', 'min:1', 'max:30'],
            'experience_requirements.*.field' => ['required', 'string', 'max:255'],
            'experience_requirements.*.months' => ['required', 'integer', 'min:0', 'max:600'],
            'education_level' => ['required'],
            'education_field' => ['required', 'string', 'max:255'],
        ], $this->workTypeMessages());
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
