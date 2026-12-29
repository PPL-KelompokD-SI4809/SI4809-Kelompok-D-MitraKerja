<?php

namespace App\Http\Controllers;

use App\Models\JobVacancy;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    public function index(Request $request): View|Response
    {
        try {
            $counts = JobVacancy::query()->withCurrentReview()
                ->selectRaw('job_vacancies.status, count(*) as total')
                ->whereIn('job_vacancies.status', JobVacancy::REVIEWED_STATUSES)
                ->where(DB::raw(JobVacancy::REVIEW_ADMIN), $request->user()->id)
                ->groupBy('job_vacancies.status')->pluck('total', 'job_vacancies.status');

            $queue = JobVacancy::query()->where('status', JobVacancy::STATUS_PENDING_VERIFICATION);
            $pendingCount = $queue->count();
            $pending = $queue->with('employer.companyProfile')->orderBy('updated_at')->orderBy('id')->limit(5)->get();
        } catch (QueryException $exception) {
            report($exception);

            return response()->view('admin.dashboard', ['counts' => null, 'pending' => null, 'pendingCount' => null], 503);
        }

        return view('admin.dashboard', compact('counts', 'pending', 'pendingCount') + [
            'reviewTimezone' => AdminVacancyQueueController::REVIEW_TIMEZONE,
        ]);
    }
}
