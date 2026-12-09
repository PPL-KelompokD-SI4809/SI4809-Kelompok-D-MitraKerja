<?php

namespace App\Http\Controllers;

use App\Models\JobVacancy;
use Illuminate\View\View;

class AdminVacancyQueueController extends Controller
{
    public function index(): View
    {
        $vacancies = JobVacancy::query()
            ->with('employer.companyProfile')
            ->where('status', JobVacancy::STATUS_PENDING_VERIFICATION)
            ->orderBy('updated_at')
            ->orderBy('id')
            ->paginate(15);

        return view('admin.vacancies.queue', compact('vacancies'));
    }
}
