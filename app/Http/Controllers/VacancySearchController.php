<?php

namespace App\Http\Controllers;

use App\Enums\EmploymentType;
use App\Enums\WorkArrangement;
use App\Http\Requests\FilterVacanciesRequest;
use App\Models\JobApplication;
use App\Models\JobVacancy;
use App\Services\VacancyMatcher;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VacancySearchController extends Controller
{
    public function index(FilterVacanciesRequest $request, VacancyMatcher $matcher): View
    {
        $filters = $request->validated();

        $vacancies = JobVacancy::active()
            ->filtered($filters)
            ->with('employer.companyProfile')
            ->latest('id')
            ->paginate(12)
            ->appends($filters);

        $appliedApplications = collect();
        $vacancyMatches = [];
        $user = $request->user();
        if ($user?->isJobSeeker() && $vacancies->isNotEmpty()) {
            $appliedApplications = JobApplication::query()
                ->forJobSeeker($user)
                ->whereIn('job_vacancy_id', $vacancies->pluck('id'))
                ->get()
                ->keyBy('job_vacancy_id');

            $publishedVacancies = $vacancies->getCollection()
                ->filter(fn (JobVacancy $vacancy) => $vacancy->isPublished());

            if ($publishedVacancies->isNotEmpty()) {
                $profile = $user->jobSeekerProfileDetail;
                foreach ($publishedVacancies as $vacancy) {
                    $vacancyMatches[$vacancy->id] = $matcher->compare($profile, $vacancy);
                }
            }
        }

        $locations = JobVacancy::active()
            ->where('location', '!=', '')
            ->distinct()
            ->orderBy('location')
            ->pluck('location');

        return view('vacancies.search', [
            'vacancies' => $vacancies,
            'keyword' => $filters['q'] ?? '',
            'filters' => $filters,
            'locations' => $locations,
            'employmentTypes' => EmploymentType::values(),
            'workArrangements' => WorkArrangement::values(),
            'hasFilters' => $request->anyFilled(['location', 'employment_type', 'work_arrangement']),
            'appliedApplications' => $appliedApplications,
            'vacancyMatches' => $vacancyMatches,
        ]);
    }

    public function show(Request $request, int $vacancy, VacancyMatcher $matcher): View
    {
        $jobVacancy = JobVacancy::query()
            ->with('employer.companyProfile')
            ->findOrFail($vacancy);

        abort_unless($jobVacancy->isActive(), 404);

        $existingApplication = null;
        $user = $request->user();
        if ($user?->isJobSeeker()) {
            $existingApplication = JobApplication::query()
                ->forJobSeeker($user)
                ->where('job_vacancy_id', $jobVacancy->id)
                ->first();
        }

        return view('vacancies.show', [
            'vacancy' => $jobVacancy,
            'existingApplication' => $existingApplication,
            'vacancyMatch' => $user?->isJobSeeker() && $jobVacancy->isPublished()
                ? $matcher->compare($user->jobSeekerProfileDetail, $jobVacancy)
                : null,
        ]);
    }
}
