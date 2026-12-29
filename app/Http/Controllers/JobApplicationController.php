<?php

namespace App\Http\Controllers;

use App\Enums\ApplicationStatus;
use App\Http\Requests\StoreJobApplicationRequest;
use App\Http\Requests\UpdateApplicationStatusRequest;
use App\Models\JobApplication;
use App\Models\JobVacancy;
use App\Notifications\RecruitmentNotification;
use App\Support\JobSeekerCv;
use App\Support\ListingPeriod;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class JobApplicationController extends Controller
{
    /**
     * Store a new job application for the authenticated job seeker.
     */
    public function store(StoreJobApplicationRequest $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validated();
        $user = $request->user();

        try {
            $application = DB::transaction(function () use ($user, $validated): JobApplication {
                $application = JobApplication::submitFor($user, $validated);
                $application->load(['jobVacancy.employer.companyProfile', 'jobSeeker']);
                $user->notifyNow(RecruitmentNotification::applicationSent($application));
                $application->jobVacancy->employer?->notifyNow(RecruitmentNotification::newCandidate($application));

                return $application;
            }, 3);

            if ($request->wantsJson()) {
                return response()->json([
                    'message' => 'Lamaran berhasil dikirim.',
                    'data' => $application->toSummaryArray(),
                ], 201);
            }

            return redirect()->back()->with('status', 'Lamaran berhasil dikirim.');
        } catch (QueryException $exception) {
            if ($this->isUniqueConstraintViolation($exception)) {
                $duplicateMessage = 'Anda sudah mengirimkan lamaran untuk lowongan ini.';

                if ($request->wantsJson()) {
                    return response()->json([
                        'message' => $duplicateMessage,
                        'errors' => ['job_vacancy_id' => [$duplicateMessage]],
                    ], 422);
                }

                return redirect()->back()
                    ->withInput($request->only('job_vacancy_id', 'cover_letter'))
                    ->withErrors(['job_vacancy_id' => $duplicateMessage]);
            }

            Log::error('Gagal menyimpan lamaran pencari kerja.', [
                'job_seeker_id' => $user?->id,
                'job_vacancy_id' => $validated['job_vacancy_id'] ?? null,
                'exception' => $exception->getMessage(),
            ]);

            if ($request->wantsJson()) {
                return response()->json([
                    'message' => 'Terjadi kesalahan saat menyimpan lamaran.',
                ], 503);
            }

            return redirect()->back()
                ->withInput($request->only('job_vacancy_id', 'cover_letter'))
                ->withErrors(['application' => 'Lamaran gagal disimpan. Silakan coba lagi.']);
        }
    }

    /**
     * List applications submitted by the authenticated job seeker.
     */
    public function jobSeekerIndex(Request $request): JsonResponse|View|Response
    {
        try {
            $applications = JobApplication::query()
                ->forJobSeeker($request->user())
                ->with(['jobVacancy.employer.companyProfile'])
                ->latest('submitted_at')
                ->latest('id')
                ->get();
        } catch (QueryException $exception) {
            report($exception);

            if ($request->wantsJson()) {
                return response()->json(['message' => 'Daftar lamaran gagal dimuat.'], 503);
            }

            return response()->view('applications.index', [
                'applications' => collect(),
                'statusCounts' => $this->buildStatusCounts(collect()),
                'loadError' => 'Daftar lamaran gagal dimuat saat ini. Silakan muat ulang halaman atau coba beberapa saat lagi.',
            ], 503);
        }

        if ($request->wantsJson()) {
            return response()->json([
                'data' => $applications->map(fn (JobApplication $application): array => $application->toSummaryArray())->values(),
            ]);
        }

        return view('applications.index', [
            'applications' => $applications,
            'statusCounts' => $this->buildStatusCounts($applications),
            'loadError' => null,
        ]);
    }

    /**
     * List applications received for a vacancy owned by the authenticated employer.
     */
    public function employerVacancyApplications(Request $request, int $vacancy): JsonResponse|View|Response
    {
        $filters = $this->candidateFilters($request);
        try {
            $jobVacancy = JobVacancy::query()->findOrFail($vacancy);

            if ($jobVacancy->employer_id !== $request->user()->id) {
                if ($request->wantsJson()) {
                    return response()->json(['message' => 'Anda tidak berwenang mengakses kandidat lowongan ini.'], 403);
                }

                abort(403, 'Anda tidak berwenang mengakses kandidat lowongan ini.');
            }

            $query = JobApplication::query()->where('job_vacancy_id', $jobVacancy->id);
            if ($request->wantsJson()) {
                $applications = $query->with(['jobSeeker', 'jobVacancy.employer.companyProfile'])
                    ->latest('submitted_at')->latest('id')->get();

                return response()->json([
                    'data' => $applications->map(fn (JobApplication $application): array => $application->toSummaryArray())->values(),
                ]);
            }

            $statusCounts = (clone $query)->selectRaw('status, count(*) as total')
                ->groupBy('status')->pluck('total', 'status');
            $statusCounts['total'] = $statusCounts->sum();

            if (isset($filters['period'])) {
                [$from, $until] = ListingPeriod::bounds($filters['period']);
                $query->where('submitted_at', '>=', $from)->where('submitted_at', '<', $until);
            }
            if (isset($filters['status'])) {
                $query->where('status', $filters['status']);
            }
            $applications = $query->with(['jobSeeker:id,name,email', 'jobSeeker.jobSeekerProfileDetail'])
                ->latest('submitted_at')->latest('id')->paginate(15)->appends($filters);
        } catch (QueryException $exception) {
            report($exception);

            if ($request->wantsJson()) {
                return response()->json(['message' => 'Daftar kandidat gagal dimuat.'], 503);
            }

            return response()->view('employer.vacancies.candidates', [
                'vacancy' => null,
                'vacancyId' => $vacancy,
                'applications' => collect(),
                'statusCounts' => $this->buildStatusCounts(collect()),
                'loadError' => 'Daftar kandidat gagal dimuat saat ini. Silakan muat ulang halaman atau coba beberapa saat lagi.',
            ], 503);
        }

        return view('employer.vacancies.candidates', [
            'vacancy' => $jobVacancy,
            'vacancyId' => $jobVacancy->id,
            'applications' => $applications,
            'statusCounts' => $statusCounts,
            'filters' => $filters,
            'periodOptions' => array_map(fn ($option) => $option['label'], ListingPeriod::OPTIONS),
            'loadError' => null,
        ]);
    }

    public function previewCandidateCv(Request $request, int $vacancy, int $application): StreamedResponse
    {
        $jobVacancy = JobVacancy::query()->findOrFail($vacancy);
        abort_unless($jobVacancy->employer_id === $request->user()->id, 403);

        $record = $jobVacancy->applications()
            ->with('jobSeeker.jobSeekerProfileDetail')
            ->findOrFail($application);

        return JobSeekerCv::response($record->jobSeeker?->jobSeekerProfileDetail?->cv_path);
    }

    private function candidateFilters(Request $request): array
    {
        $period = ListingPeriod::selected($request->query('period'));
        $status = $request->query('status');
        $filters = [];
        if ($period !== null) {
            $filters['period'] = $period;
        }
        if (in_array($status, ApplicationStatus::values(), true)) {
            $filters['status'] = $status;
        }

        return $filters;
    }

    /**
     * Update the selection status of a candidate application for a vacancy owned by the employer.
     */
    public function updateStatus(
        UpdateApplicationStatusRequest $request,
        int $vacancy,
        int $application,
    ): JsonResponse|RedirectResponse {
        $validated = $request->validated();

        try {
            $jobVacancy = JobVacancy::query()->findOrFail($vacancy);

            if ($jobVacancy->employer_id !== $request->user()->id) {
                if ($request->wantsJson()) {
                    return response()->json(['message' => 'Anda tidak berwenang memperbarui tahap seleksi kandidat lowongan ini.'], 403);
                }

                abort(403, 'Anda tidak berwenang memperbarui tahap seleksi kandidat lowongan ini.');
            }

            $record = DB::transaction(function () use ($jobVacancy, $application, $validated): JobApplication {
                $record = $jobVacancy->applications()->lockForUpdate()->findOrFail($application);
                $record->status = $validated['status'];
                $record->status_updated_at = now();

                if (array_key_exists('candidate_note', $validated)) {
                    $note = is_string($validated['candidate_note']) ? trim($validated['candidate_note']) : null;
                    $record->candidate_note = $note !== '' ? $note : null;
                }

                $record->save();
                if ($record->wasChanged(['status', 'candidate_note'])) {
                    $record->setRelation('jobVacancy', $jobVacancy);
                    $record->jobSeeker?->notifyNow(
                        RecruitmentNotification::selectionUpdated($record, $record->wasChanged('status')),
                    );
                }

                return $record;
            }, 3);

            $record->load(['jobVacancy.employer.companyProfile', 'jobSeeker']);

            if ($request->wantsJson()) {
                return response()->json([
                    'message' => 'Tahap seleksi kandidat berhasil diperbarui.',
                    'data' => $record->toSummaryArray(),
                ]);
            }

            return redirect()
                ->route('employer.vacancies.applications', ['vacancy' => $jobVacancy->id, ...$this->candidateFilters($request)])
                ->with('status', 'Tahap seleksi kandidat berhasil diperbarui.');
        } catch (QueryException $exception) {
            Log::error('Gagal memperbarui tahap seleksi kandidat.', [
                'employer_id' => $request->user()?->id,
                'job_vacancy_id' => $vacancy,
                'job_application_id' => $application,
                'exception' => $exception->getMessage(),
            ]);

            if ($request->wantsJson()) {
                return response()->json([
                    'message' => 'Tahap seleksi kandidat gagal diperbarui. Silakan coba lagi.',
                ], 503);
            }

            return redirect()
                ->back()
                ->with('invalid_candidate_application', $application)
                ->withInput($request->only('status', 'candidate_note'))
                ->withErrors(['status' => 'Tahap seleksi kandidat gagal diperbarui. Silakan coba lagi.']);
        }
    }

    /**
     * Show a single application record only to authorized roles.
     */
    public function show(Request $request, int $application): JsonResponse
    {
        try {
            $record = JobApplication::query()
                ->with(['jobVacancy.employer.companyProfile', 'jobSeeker'])
                ->findOrFail($application);
        } catch (QueryException $exception) {
            report($exception);

            return response()->json(['message' => 'Data lamaran gagal dimuat.'], 503);
        }

        if (! $record->canBeViewedBy($request->user())) {
            return response()->json(['message' => 'Anda tidak berwenang melihat data lamaran ini.'], 403);
        }

        return response()->json([
            'data' => $record->toSummaryArray(),
        ]);
    }

    /**
     * Build per-status application counts for the summary header.
     *
     * @param  Collection<int, JobApplication>  $applications
     * @return array<string, int>
     */
    private function buildStatusCounts(Collection $applications): array
    {
        $counts = [
            'total' => $applications->count(),
        ];

        foreach (ApplicationStatus::cases() as $status) {
            $counts[$status->value] = $applications->where('status', $status->value)->count();
        }

        return $counts;
    }

    private function isUniqueConstraintViolation(QueryException $exception): bool
    {
        $sqlState = (string) ($exception->errorInfo[0] ?? $exception->getCode());

        return in_array($sqlState, ['23000', '23505'], true);
    }
}
