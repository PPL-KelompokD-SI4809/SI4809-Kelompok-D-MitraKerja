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

class AdminVacancyDecisionController extends Controller
{
    public function show(Request $request, string $id): View|Response|JsonResponse
    {
        if (! ctype_digit($id)) {
            abort(404);
        }

        try {
            $vacancy = JobVacancy::query()
                ->with(['employer.companyProfile', 'verificationDecisions'])
                ->findOrFail($id);
        } catch (QueryException $exception) {
            report($exception);

            if ($request->wantsJson()) {
                return response()->json([
                    'message' => 'Detail pengajuan gagal dimuat.',
                ], 503);
            }

            return response()->view('admin.vacancies.show', ['vacancy' => null], 503);
        }

        if ($request->wantsJson()) {
            return response()->json([
                'vacancy' => $vacancy,
                'decisions' => $vacancy->verificationDecisions->map->toHistoryArray()->values(),
            ]);
        }

        return view('admin.vacancies.show', compact('vacancy'));
    }

    public function store(Request $request, string $id): RedirectResponse|JsonResponse
    {
        if (! ctype_digit($id)) {
            abort(404);
        }

        $vacancy = JobVacancy::query()->findOrFail($id);

        $rawNote = $request->input('note');
        if (is_string($rawNote)) {
            $trimmedNote = trim($rawNote);
            $request->merge(['note' => $trimmedNote === '' ? null : $trimmedNote]);
        }

        $validated = $request->validate([
            'decision' => ['required', 'string', Rule::in(VerificationDecision::DECISIONS)],
            'note' => [
                Rule::requiredIf(fn (): bool => in_array(
                    $request->input('decision'),
                    [VerificationDecision::DECISION_REJECTED, VerificationDecision::DECISION_NEEDS_REVISION],
                    true
                )),
                'nullable',
                'string',
                'max:2000',
            ],
        ], [
            'decision.required' => 'Keputusan verifikasi wajib dipilih.',
            'decision.in' => 'Keputusan verifikasi tidak valid.',
            'note.required' => 'Alasan atau catatan wajib diisi untuk keputusan ditolak atau perlu perbaikan.',
            'note.max' => 'Catatan keputusan maksimal 2000 karakter.',
        ]);

        $decisionRecord = DB::transaction(function () use ($request, $vacancy, $validated): VerificationDecision {
            $record = VerificationDecision::create([
                'job_vacancy_id' => $vacancy->id,
                'admin_id' => $request->user()->id,
                'decision' => $validated['decision'],
                'note' => $validated['note'] ?? null,
                'decided_at' => now(),
            ]);

            $vacancy->forceFill([
                'status' => $validated['decision'],
            ])->save();

            return $record;
        });

        if ($request->wantsJson()) {
            return response()->json([
                'message' => 'Keputusan verifikasi berhasil disimpan.',
                'data' => $decisionRecord->toHistoryArray(),
            ], 201);
        }

        return redirect()
            ->route('admin.vacancies.show', $vacancy->id)
            ->with('success', 'Keputusan verifikasi berhasil disimpan.');
    }

    public function history(Request $request, string $id): JsonResponse|View|Response
    {
        if (! ctype_digit($id)) {
            abort(404);
        }

        try {
            $vacancy = JobVacancy::query()
                ->with('verificationDecisions')
                ->findOrFail($id);
        } catch (QueryException $exception) {
            report($exception);

            if ($request->wantsJson()) {
                return response()->json([
                    'message' => 'Riwayat keputusan gagal dimuat.',
                ], 503);
            }

            return response()->view('admin.vacancies.show', ['vacancy' => null], 503);
        }

        if ($request->wantsJson()) {
            return response()->json([
                'job_vacancy_id' => $vacancy->id,
                'decisions' => $vacancy->verificationDecisions->map->toHistoryArray()->values(),
            ]);
        }

        return view('admin.vacancies.show', compact('vacancy'));
    }
}
