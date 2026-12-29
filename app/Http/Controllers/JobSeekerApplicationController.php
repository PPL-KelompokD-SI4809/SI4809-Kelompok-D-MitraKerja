<?php

namespace App\Http\Controllers;

use App\Enums\ApplicationStatus;
use App\Models\JobApplication;
use App\Support\ListingPeriod;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class JobSeekerApplicationController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        $filters = $this->listFilters($request);
        if (! Schema::hasTable('job_applications')) {
            if ($request->expectsJson()) {
                return response()->json(['applications' => []]);
            }

            return view('jobseeker.applications.index', [
                'applications' => collect(),
                'statusCounts' => collect(),
                'filters' => $filters,
            ]);
        }

        $query = JobApplication::query()
            ->select(JobApplication::CANDIDATE_COLUMNS)
            ->forJobSeeker($request->user())
            ->with([
                'jobVacancy:id,employer_id,position,location,employment_type,work_arrangement',
                'jobVacancy.employer:id,name',
                'jobVacancy.employer.companyProfile:id,user_id,company_name',
            ])
            ->orderByRaw('status_updated_at IS NULL ASC')
            ->latest('status_updated_at')
            ->latest('id');

        if ($request->expectsJson()) {
            return response()->json([
                'applications' => $query->get()->map(
                    fn (JobApplication $application): array => $this->serializeForCandidate($application)
                )->values(),
            ]);
        }

        $statusCounts = JobApplication::forJobSeeker($request->user())
            ->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        if (isset($filters['period'])) {
            [$start, $end] = ListingPeriod::bounds($filters['period']);
            $query->where('submitted_at', '>=', $start)->where('submitted_at', '<', $end);
        }
        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }
        $applications = $query->paginate(12)->appends($filters);
        if ($request->isMethod('GET')) {
            $request->user()->unseenApplicationStageUpdates()->update(['applications_seen_at' => now()]);
        }

        return view('jobseeker.applications.index', [
            'applications' => $applications,
            'statusCounts' => $statusCounts,
            'filters' => $filters,
        ]);
    }

    public function show(Request $request, int $id): View|JsonResponse
    {
        abort_unless(Schema::hasTable('job_applications'), 404);

        $application = JobApplication::query()
            ->select(JobApplication::CANDIDATE_COLUMNS)
            ->with([
                'jobVacancy:id,employer_id,position,location,employment_type,work_arrangement,status,verification_decision,verified_at,published_at',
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

        $listContext = $this->listFilters($request);
        $page = $request->query('page');
        if (is_string($page) && ctype_digit($page) && (int) $page > 1) {
            $listContext['page'] = (int) $page;
        }

        return view('jobseeker.applications.show', [
            'application' => $application,
            'listContext' => $listContext,
        ]);
    }

    private function listFilters(Request $request): array
    {
        $period = ListingPeriod::selected($request->query('period'));
        $status = $request->query('status');

        return array_filter([
            'period' => $period,
            'status' => in_array($status, ApplicationStatus::values(), true) ? $status : null,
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
