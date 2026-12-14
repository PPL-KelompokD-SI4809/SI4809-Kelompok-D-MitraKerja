<?php

namespace App\Http\Controllers;

use App\Models\JobApplication;
use App\Models\JobVacancy;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VacancySearchController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate(['q' => ['nullable', 'string', 'max:100']]);
        $keyword = trim($validated['q'] ?? '');

        $vacancies = JobVacancy::query()
            ->with('employer.companyProfile')
            ->where('status', JobVacancy::STATUS_APPROVED)
            ->when($keyword !== '', function ($query) use ($keyword) {
                $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], mb_strtolower($keyword)).'%';
                $query->where(function ($query) use ($pattern) {
                    $query->whereRaw("LOWER(position) LIKE ? ESCAPE '!'", [$pattern])
                        ->orWhereRaw("LOWER(description) LIKE ? ESCAPE '!'", [$pattern])
                        ->orWhereHas('employer.companyProfile', fn ($company) => $company->whereRaw("LOWER(company_name) LIKE ? ESCAPE '!'", [$pattern]));
                });
            })
            ->latest('id')
            ->paginate(12)
            ->withQueryString();

        $appliedApplications = collect();
        $user = $request->user();
        if ($user?->isJobSeeker() && $vacancies->isNotEmpty()) {
            $appliedApplications = JobApplication::query()
                ->forJobSeeker($user)
                ->whereIn('job_vacancy_id', $vacancies->pluck('id'))
                ->get()
                ->keyBy('job_vacancy_id');
        }

        return view('vacancies.search', compact('vacancies', 'keyword', 'appliedApplications'));
    }

    public function show(Request $request, int $vacancy): View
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
        ]);
    }
}
