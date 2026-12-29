<?php

namespace App\Http\Controllers;

use App\Enums\EmploymentType;
use App\Enums\WorkArrangement;
use App\Http\Requests\FilterVacanciesRequest;
use App\Models\JobApplication;
use App\Models\JobVacancy;
use App\Services\VacancyMatcher;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class VacancySearchController extends Controller
{
    public function index(FilterVacanciesRequest $request, VacancyMatcher $matcher): View|Response
    {
        $filters = $request->validated();
        $keyword = trim($filters['q'] ?? '');
        $appliedApplications = collect();
        $vacancyMatches = [];

        try {
            $vacancies = JobVacancy::query()
                ->published()
                ->filtered($filters)
                ->with('employer.companyProfile')
                ->latest('published_at')
                ->latest('id')
                ->paginate(12)
                ->appends($filters);

            $locations = JobVacancy::published()
                ->where('location', '!=', '')
                ->distinct()
                ->orderBy('location')
                ->pluck('location');

            $user = $request->user();
            if ($user?->isJobSeeker() && $vacancies->isNotEmpty()) {
                $appliedApplications = JobApplication::query()
                    ->forJobSeeker($user)
                    ->whereIn('job_vacancy_id', $vacancies->pluck('id'))
                    ->get()
                    ->keyBy('job_vacancy_id');

                foreach ($vacancies->getCollection() as $jobVacancy) {
                    $vacancyMatches[$jobVacancy->id] = $matcher->compare($user->jobSeekerProfileDetail, $jobVacancy);
                }
            }
        } catch (QueryException $exception) {
            Log::warning('Gagal memuat daftar lowongan terpublikasi.', [
                'keyword' => $keyword,
                'exception' => $exception->getMessage(),
            ]);

            return response()->view('vacancies.search', [
                'vacancies' => null,
                'keyword' => $keyword,
                'filters' => $filters,
                'locations' => collect(),
                'employmentTypes' => EmploymentType::values(),
                'workArrangements' => WorkArrangement::values(),
                'hasFilters' => $request->anyFilled(['location', 'employment_type', 'work_arrangement']),
                'appliedApplications' => collect(),
                'vacancyMatches' => [],
                'loadFailed' => true,
            ], 503);
        }

        return view('vacancies.search', [
            'vacancies' => $vacancies,
            'keyword' => $keyword,
            'filters' => $filters,
            'locations' => $locations,
            'employmentTypes' => EmploymentType::values(),
            'workArrangements' => WorkArrangement::values(),
            'hasFilters' => $request->anyFilled(['location', 'employment_type', 'work_arrangement']),
            'appliedApplications' => $appliedApplications,
            'vacancyMatches' => $vacancyMatches,
            'loadFailed' => false,
        ]);
    }

    public function show(Request $request, int $vacancy, VacancyMatcher $matcher): View|Response
    {
        try {
            $jobVacancy = JobVacancy::query()
                ->published()
                ->with('employer.companyProfile')
                ->findOrFail($vacancy);

            $user = $request->user();
            $existingApplication = null;
            if ($user?->isJobSeeker()) {
                $existingApplication = JobApplication::query()
                    ->forJobSeeker($user)
                    ->where('job_vacancy_id', $jobVacancy->id)
                    ->first();
            }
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
}
