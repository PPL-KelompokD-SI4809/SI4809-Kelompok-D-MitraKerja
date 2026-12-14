<?php

namespace App\Http\Controllers;

use App\Enums\EmploymentType;
use App\Enums\WorkArrangement;
use App\Http\Requests\FilterVacanciesRequest;
use App\Models\JobVacancy;
use Illuminate\View\View;

class VacancySearchController extends Controller
{
    public function index(FilterVacanciesRequest $request): View
    {
        $filters = $request->validated();

        $vacancies = JobVacancy::active()
            ->filtered($filters)
            ->with('employer.companyProfile')
            ->latest('id')
            ->paginate(12)
            ->appends($filters);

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
        ]);
    }
}
