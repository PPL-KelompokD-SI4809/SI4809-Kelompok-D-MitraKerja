<?php

namespace App\Http\Controllers;

use App\Enums\EmploymentType;
use App\Enums\WorkArrangement;
use App\Http\Requests\FilterVacanciesRequest;
use App\Models\JobApplication;
use App\Models\JobVacancy;
use App\Models\User;
use App\Services\VacancyMatcher;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class VacancySearchController extends Controller
{
    public function index(FilterVacanciesRequest $request, VacancyMatcher $matcher): View|Response
    {
        $filters = $request->validated();
        $search = [
            'keyword' => trim($filters['q'] ?? ''),
            'filters' => $filters,
            'employmentTypes' => EmploymentType::values(),
            'workArrangements' => WorkArrangement::values(),
            'hasFilters' => $request->anyFilled(['location', 'employment_type', 'work_arrangement']),
        ];

        try {
            $results = $this->searchVacancies($filters, $request->user(), $matcher);
        } catch (QueryException $exception) {
            Log::warning('Gagal memuat daftar lowongan terpublikasi.', [
                'keyword' => $search['keyword'],
                'exception' => $exception->getMessage(),
            ]);

            return response()->view('vacancies.search', $search + [
                'vacancies' => null,
                'locations' => collect(),
                'appliedApplications' => collect(),
                'vacancyMatches' => [],
                'loadFailed' => true,
            ], 503);
        }

        return view('vacancies.search', $search + $results + ['loadFailed' => false]);
    }

    public function show(Request $request, int $vacancy, VacancyMatcher $matcher): View|Response
    {
        try {
            $jobVacancy = $this->publishedVacanciesWithCompany()->findOrFail($vacancy);
            $user = $request->user();
            $existingApplication = $user?->isJobSeeker()
                ? JobApplication::query()->forJobSeeker($user)->where('job_vacancy_id', $jobVacancy->id)->first()
                : null;
        } catch (QueryException $exception) {
            Log::warning('Gagal memuat detail lowongan terpublikasi.', [
                'vacancy_id' => $vacancy,
                'exception' => $exception->getMessage(),
            ]);

            return response()->view('vacancies.unavailable', [], 503);
        }

        return view('vacancies.show', [
            'vacancy' => $jobVacancy,
            'existingApplication' => $existingApplication,
            'vacancyMatch' => $user?->isJobSeeker() && $jobVacancy->isPublished()
                ? $matcher->compare($user->jobSeekerProfileDetail, $jobVacancy)
                : null,
        ]);
    }

    private function searchVacancies(array $filters, ?User $user, VacancyMatcher $matcher): array
    {
        $vacancies = $this->publishedVacanciesWithCompany()
            ->filtered($filters)
            ->latest('published_at')
            ->latest('id')
            ->paginate(12);
        $vacancies->appends($filters);

        return [
            'vacancies' => $vacancies,
            'locations' => JobVacancy::published()->distinct()->orderBy('location')->pluck('location'),
        ] + $this->jobSeekerResults($user, $vacancies, $matcher);
    }

    private function jobSeekerResults(?User $user, LengthAwarePaginator $vacancies, VacancyMatcher $matcher): array
    {
        if (! $user?->isJobSeeker() || $vacancies->isEmpty()) {
            return ['appliedApplications' => collect(), 'vacancyMatches' => []];
        }

        $jobs = $vacancies->getCollection();
        $applications = JobApplication::query()
            ->forJobSeeker($user)
            ->whereIn('job_vacancy_id', $jobs->modelKeys())
            ->get();
        $profile = $user->jobSeekerProfileDetail;

        return [
            'appliedApplications' => $applications->keyBy('job_vacancy_id'),
            'vacancyMatches' => $jobs->mapWithKeys(fn (JobVacancy $job) => [
                $job->id => $matcher->compare($profile, $job),
            ])->all(),
        ];
    }

    /** @return Builder<JobVacancy> */
    private function publishedVacanciesWithCompany(): Builder
    {
        return JobVacancy::query()->published()->with('employer.companyProfile');
    }
}
