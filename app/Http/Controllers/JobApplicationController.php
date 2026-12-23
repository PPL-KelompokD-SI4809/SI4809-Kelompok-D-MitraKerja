<?php

namespace App\Http\Controllers;

use App\Enums\ApplicationStatus;
use App\Http\Requests\StoreJobApplicationRequest;
use App\Models\JobApplication;
use App\Models\JobVacancy;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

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
            $application = DB::transaction(fn (): JobApplication => JobApplication::submitFor($user, $validated));

            $application->load(['jobVacancy.employer.companyProfile', 'jobSeeker']);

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
        try {
            $jobVacancy = JobVacancy::query()->findOrFail($vacancy);

            if ($jobVacancy->employer_id !== $request->user()->id) {
                if ($request->wantsJson()) {
                    return response()->json(['message' => 'Anda tidak berwenang mengakses kandidat lowongan ini.'], 403);
                }

                abort(403, 'Anda tidak berwenang mengakses kandidat lowongan ini.');
            }

            $applications = JobApplication::query()
                ->where('job_vacancy_id', $jobVacancy->id)
                ->with(['jobSeeker.jobSeekerProfileDetail', 'jobVacancy.employer.companyProfile'])
                ->latest('submitted_at')
                ->latest('id')
                ->get();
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

        if ($request->wantsJson()) {
            return response()->json([
                'data' => $applications->map(fn (JobApplication $application): array => $application->toSummaryArray())->values(),
            ]);
        }

        return view('employer.vacancies.candidates', [
            'vacancy' => $jobVacancy,
            'vacancyId' => $jobVacancy->id,
            'applications' => $applications,
            'statusCounts' => $this->buildStatusCounts($applications),
            'loadError' => null,
        ]);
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
