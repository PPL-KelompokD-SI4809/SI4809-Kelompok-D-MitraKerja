<?php

namespace App\Http\Controllers;

use App\Models\JobVacancy;
use App\Models\VerificationDecision;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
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

    public function show(Request $request, int $id): View|Response|JsonResponse
    {
        $rawPage = $request->query('page');
        $queuePage = is_string($rawPage) && ctype_digit($rawPage) && (int) $rawPage > 1 ? (int) $rawPage : null;

        try {
            $vacancy = JobVacancy::query()
                ->with(['employer.companyProfile', 'reviewer', 'verificationDecisions'])
                ->findOrFail($id);
        } catch (QueryException $exception) {
            report($exception);

            if ($request->wantsJson()) {
                return response()->json([
                    'message' => 'Detail pengajuan gagal dimuat.',
                ], 503);
            }

            return response()->view('admin.vacancies.show', ['vacancy' => null, 'queuePage' => $queuePage], 503);
        }

        if ($request->wantsJson()) {
            return response()->json($vacancy);
        }

        return view('admin.vacancies.show', compact('vacancy', 'queuePage'));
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
            DB::transaction(function () use ($vacancy, $admin): void {
                $vacancy->approveBy($admin);

                VerificationDecision::create([
                    'job_vacancy_id' => $vacancy->id,
                    'admin_id' => $admin->id,
                    'decision' => VerificationDecision::DECISION_APPROVED,
                    'note' => null,
                    'decided_at' => $vacancy->verified_at ?? now(),
                ]);
            });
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

    public function decide(Request $request, int $id): RedirectResponse|JsonResponse
    {
        $vacancy = JobVacancy::query()->findOrFail($id);

        if ($vacancy->status !== JobVacancy::STATUS_PENDING_VERIFICATION) {
            $message = 'Keputusan hanya dapat diberikan untuk pengajuan yang sedang menunggu verifikasi.';

            if ($request->wantsJson()) {
                return response()->json(['message' => $message], 422);
            }

            return back()->withErrors(['decision' => $message]);
        }

        $validated = $request->validate([
            'decision' => ['required', 'string', Rule::in(JobVacancy::DECISION_STATUSES)],
            'decision_note' => ['required', 'string', 'min:10', 'max:2000'],
        ], [
            'decision.required' => 'Pilih keputusan untuk pengajuan lowongan.',
            'decision.in' => 'Pilihan keputusan tidak valid.',
            'decision_note.required' => 'Alasan atau catatan tindak lanjut wajib diisi.',
            'decision_note.min' => 'Alasan atau catatan minimal 10 karakter agar dapat ditindaklanjuti.',
            'decision_note.max' => 'Alasan atau catatan maksimal 2000 karakter.',
        ]);

        $decidedAt = now();
        $note = trim($validated['decision_note']);

        DB::transaction(function () use ($request, $vacancy, $validated, $note, $decidedAt): void {
            $vacancy->status = $validated['decision'];
            $vacancy->decision_note = $note;
            $vacancy->reviewed_by = $request->user()->id;
            $vacancy->reviewed_at = $decidedAt;
            $vacancy->save();

            VerificationDecision::create([
                'job_vacancy_id' => $vacancy->id,
                'admin_id' => $request->user()->id,
                'decision' => $validated['decision'],
                'note' => $note,
                'decided_at' => $decidedAt,
            ]);
        });

        $successMessage = $vacancy->status === JobVacancy::STATUS_REJECTED
            ? 'Pengajuan lowongan ditolak dan alasan telah disimpan.'
            : 'Permintaan perbaikan lowongan dan catatan telah dikirim ke perusahaan.';

        if ($request->wantsJson()) {
            return response()->json([
                'message' => $successMessage,
                'vacancy' => $vacancy->fresh(),
            ]);
        }

        return redirect()->route('admin.vacancies.queue')->with('success', $successMessage);
    }
}
