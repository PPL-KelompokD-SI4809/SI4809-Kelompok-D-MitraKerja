<?php

namespace App\Http\Controllers;

use App\Models\JobVacancy;
use App\Notifications\RecruitmentNotification;
use App\Support\VacancyDraftValidation;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class JobVacancyDraftController extends Controller
{
    public function __construct(private readonly VacancyDraftValidation $validation) {}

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
        $this->validation->prepareLists($request);
        $data = $this->validation->validatedData($request, complete: true);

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
        // Check ownership before returning validation errors. Recheck under the write lock.
        $this->ownedEditableVacancies($request)->findOrFail($id);
        $this->validation->prepareLists($request);
        $data = $this->validation->validatedData($request, complete: true);

        try {
            $vacancy = $this->savePageChanges($request, $id, $data);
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

    private function savePageChanges(Request $request, int $id, array $data): JobVacancy
    {
        return DB::transaction(function () use ($request, $id, $data): JobVacancy {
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
    }

    public function destroyPage(Request $request, int $id): RedirectResponse
    {
        try {
            DB::transaction(function () use ($request, $id): void {
                $draft = $this->ownedDrafts($request)->lockForUpdate()->findOrFail($id);
                $draft->delete();
            }, 3);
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

                $this->validation->validateSubmission($vacancy);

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
        return response()->json($this->saveDraft($request, $this->validation->validatedData($request)), 201);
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
            $vacancy->fill($this->validation->validatedData($request));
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
}
