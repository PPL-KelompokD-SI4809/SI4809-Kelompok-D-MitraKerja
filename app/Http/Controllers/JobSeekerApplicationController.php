<?php

namespace App\Http\Controllers;

use App\Models\JobApplication;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class JobSeekerApplicationController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        if (! Schema::hasTable('job_applications')) {
            if ($request->expectsJson()) {
                return response()->json(['applications' => []]);
            }

            return view('jobseeker.applications.index', [
                'applications' => collect(),
            ]);
        }

        $applications = JobApplication::query()
            ->select(JobApplication::CANDIDATE_COLUMNS)
            ->where('job_seeker_id', $request->user()->id)
            ->with([
                'jobVacancy:id,employer_id,position,location,employment_type,work_arrangement',
                'jobVacancy.employer:id,name',
                'jobVacancy.employer.companyProfile:id,user_id,company_name',
            ])
            ->orderByRaw('status_updated_at IS NULL ASC')
            ->latest('status_updated_at')
            ->latest('id')
            ->get();

        if ($request->expectsJson()) {
            return response()->json([
                'applications' => $applications->map(
                    fn (JobApplication $application): array => $this->serializeForCandidate($application)
                )->values(),
            ]);
        }

        return view('jobseeker.applications.index', [
            'applications' => $applications,
        ]);
    }

    public function show(Request $request, int $id): View|JsonResponse
    {
        abort_unless(Schema::hasTable('job_applications'), 404);

        $application = JobApplication::query()
            ->select(JobApplication::CANDIDATE_COLUMNS)
            ->with([
                'jobVacancy:id,employer_id,position,location,employment_type,work_arrangement',
                'jobVacancy.employer:id,name',
                'jobVacancy.employer.companyProfile:id,user_id,company_name',
            ])
            ->findOrFail($id);

        if ((int) $application->job_seeker_id !== (int) $request->user()->id) {
            abort(403, 'Anda tidak memiliki akses ke lamaran ini.');
        }

        if ($request->expectsJson()) {
            return response()->json([
                'application' => $this->serializeForCandidate($application),
            ]);
        }

        return view('jobseeker.applications.show', [
            'application' => $application,
        ]);
    }

    /**
     * Explicitly whitelist fields exposed to the job seeker.
     *
     * @return array<string, mixed>
     */
    private function serializeForCandidate(JobApplication $application): array
    {
        $meta = $application->statusMeta();
        $vacancy = $application->jobVacancy;
        $companyName = $vacancy?->employer?->companyProfile?->company_name
            ?? $vacancy?->employer?->name
            ?? 'Perusahaan';

        return [
            'id' => $application->id,
            'job_vacancy_id' => $application->job_vacancy_id,
            'status' => $application->status,
            'status_label' => $meta['label'],
            'has_status_update' => $application->hasStatusUpdate(),
            'status_updated_at' => $application->status_updated_at?->toIso8601String(),
            'status_message' => $application->hasStatusUpdate()
                ? null
                : 'Lamaran terkirim, belum ada pembaruan dari perusahaan.',
            'candidate_note' => $application->candidate_note ?: null,
            'applied_at' => ($application->submitted_at ?? $application->created_at)?->toIso8601String(),
            'vacancy' => [
                'position' => $vacancy?->position ?? 'Lowongan',
                'location' => $vacancy?->location,
                'employment_type' => $vacancy?->employment_type,
                'work_arrangement' => $vacancy?->work_arrangement,
                'company_name' => $companyName,
            ],
        ];
    }
}
