<?php

namespace App\Http\Controllers;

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
            ->where('status', 'approved')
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

        return view('vacancies.search', compact('vacancies', 'keyword'));
    }
}
