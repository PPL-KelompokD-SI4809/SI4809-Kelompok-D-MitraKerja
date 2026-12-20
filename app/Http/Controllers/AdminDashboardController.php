<?php

namespace App\Http\Controllers;

use App\Models\JobVacancy;
use Illuminate\Database\QueryException;
use Illuminate\Http\Response;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    public function index(): View|Response
    {
        try {
            $counts = JobVacancy::query()
                ->selectRaw('status, count(*) as total')
                ->whereIn('status', [JobVacancy::STATUS_PENDING_VERIFICATION, JobVacancy::STATUS_APPROVED, JobVacancy::STATUS_REJECTED, JobVacancy::STATUS_NEEDS_REVISION])
                ->groupBy('status')->pluck('total', 'status');

            $pending = JobVacancy::query()->with('employer.companyProfile')
                ->where('status', JobVacancy::STATUS_PENDING_VERIFICATION)
                ->orderBy('updated_at')->orderBy('id')->limit(5)->get();
        } catch (QueryException $exception) {
            report($exception);

            return response()->view('admin.dashboard', ['counts' => null, 'pending' => null], 503);
        }

        return view('admin.dashboard', compact('counts', 'pending'));
    }
}
