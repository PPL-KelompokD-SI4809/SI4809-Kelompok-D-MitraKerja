<?php

namespace App\Http\Controllers;

use App\Models\JobVacancy;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class AdminVacancyQueueController extends Controller
{
    public function index(Request $request): View|Response|JsonResponse
    {
        try {
            $vacancies = JobVacancy::query()
                ->with('employer.companyProfile')
                ->where('status', JobVacancy::STATUS_PENDING_VERIFICATION)
                ->orderBy('updated_at')
                ->orderBy('id')
                ->paginate(15);
        } catch (QueryException $exception) {
            report($exception);

            if ($request->wantsJson()) {
                return response()->json([
                    'message' => 'Antrean pengajuan gagal dimuat.',
                ], 503);
            }

            return response()->view('admin.vacancies.queue', ['vacancies' => null], 503);
        }

        if ($request->wantsJson()) {
            return response()->json($vacancies);
        }

        return view('admin.vacancies.queue', compact('vacancies'));
    }
}
