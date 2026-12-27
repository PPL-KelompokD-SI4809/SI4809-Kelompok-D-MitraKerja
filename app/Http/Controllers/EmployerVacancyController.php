<?php

namespace App\Http\Controllers;

use App\Models\JobVacancy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class EmployerVacancyController extends Controller
{
    public function dashboard(Request $request): View
    {
        $user = $request->user();
        $company = $user->companyProfile;
        $name = $company?->company_name ?: $user->name;
        $initials = str($name)->squish()->explode(' ')->take(2)
            ->map(fn (string $word) => mb_substr($word, 0, 1))->implode('');

        $recent = $this->ownedVacancies($request)->latest('updated_at')->latest('id');

        return view('dashboard.employer', [
            'user' => $user,
            'company' => $company,
            'name' => $name,
            'initials' => mb_strtoupper($initials),
            'active' => (clone $recent)->published()
                ->select(['id', 'position', 'location', 'work_arrangement'])
                ->withCount('applications')->limit(3)->get(),
            'drafts' => (clone $recent)->where('status', JobVacancy::STATUS_DRAFT)
                ->limit(2)->get(['id', 'position']),
            'submissions' => (clone $recent)->whereIn('status', [
                JobVacancy::STATUS_PENDING_VERIFICATION,
                JobVacancy::STATUS_NEEDS_REVISION,
                JobVacancy::STATUS_REJECTED,
            ])
                ->limit(3)->get(['id', 'position', 'status']),
        ]);
    }

    public function index(Request $request): View|Response
    {
        try {
            $vacancies = $this->ownedVacancies($request)
                ->latest('updated_at')
                ->latest('id')
                ->paginate(10, ['id', 'position', 'location', 'status', 'decision_note', 'reviewed_at', 'updated_at']);
        } catch (QueryException $exception) {
            report($exception);

            return response()->view('employer.vacancies.index', ['vacancies' => null], 503);
        }

        return view('employer.vacancies.index', compact('vacancies'));
    }

    public function show(Request $request, string $id): View|Response
    {
        try {
            $vacancy = $this->ownedVacancies($request)
                ->with('verificationDecisions')
                ->findOrFail($id);
        } catch (QueryException $exception) {
            report($exception);

            return response()->view('employer.vacancies.show', ['vacancy' => null], 503);
        }

        return view('employer.vacancies.show', compact('vacancy'));
    }

    public function history(Request $request, string $id): JsonResponse
    {
        try {
            $vacancy = $this->ownedVacancies($request)
                ->with('verificationDecisions')
                ->findOrFail($id);
        } catch (QueryException $exception) {
            report($exception);

            return response()->json([
                'message' => 'Riwayat keputusan gagal dimuat.',
            ], 503);
        }

        return response()->json([
            'job_vacancy_id' => $vacancy->id,
            'decisions' => $vacancy->verificationDecisions->map->toHistoryArray()->values(),
        ]);
    }

    /** @return Builder<JobVacancy> */
    private function ownedVacancies(Request $request): Builder
    {
        return JobVacancy::query()->where('employer_id', $request->user()->id);
    }
}
