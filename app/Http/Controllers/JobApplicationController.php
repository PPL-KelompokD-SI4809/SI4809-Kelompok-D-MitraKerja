<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreJobApplicationRequest;
use App\Models\JobApplication;
use App\Models\JobVacancy;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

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
                $application = new JobApplication([
                    'job_vacancy_id' => (int) $validated['job_vacancy_id'],
                    'job_seeker_id' => $user->id,
                    'cover_letter' => $validated['cover_letter'] ?? null,
                ]);
                $application->status = JobApplication::STATUS_SUBMITTED;
                $application->submitted_at = now();
                $application->save();

                return $application;
            });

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
    public function jobSeekerIndex(Request $request): JsonResponse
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

            return response()->json(['message' => 'Daftar lamaran gagal dimuat.'], 503);
        }

        return response()->json([
            'data' => $applications->map(fn (JobApplication $application): array => $application->toSummaryArray())->values(),
        ]);
    }

    /**
     * List applications received for a vacancy owned by the authenticated employer.
     */
    public function employerVacancyApplications(Request $request, int $vacancy): JsonResponse
    {
        try {
            $jobVacancy = JobVacancy::query()->findOrFail($vacancy);

            if ($jobVacancy->employer_id !== $request->user()->id) {
                return response()->json(['message' => 'Anda tidak berwenang mengakses kandidat lowongan ini.'], 403);
            }

            $applications = JobApplication::query()
                ->where('job_vacancy_id', $jobVacancy->id)
                ->with(['jobSeeker', 'jobVacancy.employer.companyProfile'])
                ->latest('submitted_at')
                ->latest('id')
                ->get();
        } catch (QueryException $exception) {
            report($exception);

            return response()->json(['message' => 'Daftar kandidat gagal dimuat.'], 503);
        }

        return response()->json([
            'data' => $applications->map(fn (JobApplication $application): array => $application->toSummaryArray())->values(),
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

    private function isUniqueConstraintViolation(QueryException $exception): bool
    {
        $sqlState = (string) ($exception->errorInfo[0] ?? $exception->getCode());

        return in_array($sqlState, ['23000', '23505'], true);
    }
}
