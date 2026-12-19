<?php

namespace App\Http\Controllers;

use App\Models\JobApplication;
use App\Models\JobVacancy;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class VacancySearchController extends Controller
{
    public function index(Request $request): View|Response
    {
        $validated = $request->validate(['q' => ['nullable', 'string', 'max:100']]);
        $keyword = trim($validated['q'] ?? '');
        $appliedApplications = collect();

        try {
            $vacancies = JobVacancy::query()
                ->published()
                ->with('employer.companyProfile')
                ->when($keyword !== '', function ($query) use ($keyword) {
                    $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], mb_strtolower($keyword)).'%';
                    $query->where(function ($query) use ($pattern) {
                        $query->whereRaw("LOWER(position) LIKE ? ESCAPE '!'", [$pattern])
                            ->orWhereRaw("LOWER(description) LIKE ? ESCAPE '!'", [$pattern])
                            ->orWhereHas('employer.companyProfile', fn ($company) => $company->whereRaw("LOWER(company_name) LIKE ? ESCAPE '!'", [$pattern]));
                    });
                })
                ->latest('published_at')
                ->latest('id')
                ->paginate(12)
                ->withQueryString();

            $user = $request->user();
            if ($user?->isJobSeeker() && $vacancies->isNotEmpty()) {
                $appliedApplications = JobApplication::query()
                    ->forJobSeeker($user)
                    ->whereIn('job_vacancy_id', $vacancies->pluck('id'))
                    ->get()
                    ->keyBy('job_vacancy_id');
            }
        } catch (QueryException $exception) {
            Log::warning('Gagal memuat daftar lowongan terpublikasi.', [
                'keyword' => $keyword,
                'exception' => $exception->getMessage(),
            ]);

            return response()->view('vacancies.search', [
                'vacancies' => null,
                'keyword' => $keyword,
                'appliedApplications' => collect(),
                'loadFailed' => true,
            ], 503);
        }

        return view('vacancies.search', [
            'vacancies' => $vacancies,
            'keyword' => $keyword,
            'appliedApplications' => $appliedApplications,
            'loadFailed' => false,
        ]);
    }

    public function show(Request $request, int $vacancy): View|Response
    {
        try {
            $jobVacancy = JobVacancy::query()
                ->published()
                ->with('employer.companyProfile')
                ->findOrFail($vacancy);

            $existingApplication = null;
            $user = $request->user();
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
        ]);
    }
}
