<?php

namespace App\Http\Controllers;

use App\Models\JobVacancy;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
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

    public function approve(Request $request, int $id): RedirectResponse|JsonResponse
    {
        $admin = $request->user();

        if (! $admin || ! $admin->isAdmin()) {
            abort(403, 'Hanya Admin berwenang yang dapat menyetujui lowongan.');
        }

        $vacancy = JobVacancy::findOrFail($id);

        if (! $vacancy->isPendingVerification()) {
            return $this->approvalErrorResponse(
                $request,
                'Pengajuan lowongan tidak dalam status menunggu verifikasi.',
                422
            );
        }

        if (! $vacancy->meetsPublicationRequirements()) {
            return $this->approvalErrorResponse(
                $request,
                'Lowongan belum memenuhi syarat publikasi.',
                422
            );
        }

        try {
            $vacancy->approveBy($admin);
        } catch (QueryException $exception) {
            report($exception);

            return $this->approvalErrorResponse(
                $request,
                'Persetujuan lowongan gagal disimpan.',
                503
            );
        }

        if ($request->wantsJson()) {
            return response()->json([
                'message' => 'Lowongan berhasil disetujui dan siap dipublikasikan.',
                'vacancy' => $vacancy->fresh(),
            ]);
        }

        return redirect()
            ->route('admin.vacancies.queue')
            ->with('success', 'Lowongan berhasil disetujui dan memenuhi syarat publikasi.');
    }

    private function approvalErrorResponse(Request $request, string $message, int $status): RedirectResponse|JsonResponse
    {
        if ($request->wantsJson()) {
            return response()->json(['message' => $message], $status);
        }

        return redirect()
            ->route('admin.vacancies.queue')
            ->with('error', $message);
    }
}
