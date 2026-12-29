<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\HandlesVacancyLoadErrors;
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
    use HandlesVacancyLoadErrors;

    public function show(Request $request, string $id): View|Response|JsonResponse
    {
        $vacancy = $this->loadVacancy($request, $id, 'detail');

        if (! $vacancy instanceof JobVacancy) {
            return $vacancy;
        }

        if ($request->wantsJson()) {
            return response()->json([
                'vacancy' => $vacancy,
                'decisions' => VerificationDecision::historyList($vacancy->verificationDecisions),
            ]);
        }

        return view('admin.vacancies.show', compact('vacancy'));
    }

    public function store(Request $request, string $id): RedirectResponse|JsonResponse
    {
        $vacancy = $this->findNumericVacancyOrFail($id);
        $this->normalizeDecisionNote($request);
        $validated = $this->validateDecision($request);
        $decisionRecord = $this->recordDecision($request, $vacancy, $validated);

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
        $vacancy = $this->loadVacancy($request, $id, 'history');

        if (! $vacancy instanceof JobVacancy) {
            return $vacancy;
        }

        if ($request->wantsJson()) {
            return response()->json([
                'job_vacancy_id' => $vacancy->id,
                'decisions' => VerificationDecision::historyList($vacancy->verificationDecisions),
            ]);
        }

        return view('admin.vacancies.show', compact('vacancy'));
    }

    private function findNumericVacancyOrFail(string $id): JobVacancy
    {
        if (! ctype_digit($id)) {
            abort(404);
        }

        return JobVacancy::query()->findOrFail($id);
    }

    private function loadVacancy(
        Request $request,
        string $id,
        string $context = 'detail'
    ): JobVacancy|Response|JsonResponse {
        if (! ctype_digit($id)) {
            abort(404);
        }

        $relations = $context === 'history'
            ? ['verificationDecisions']
            : ['employer.companyProfile', 'verificationDecisions'];
        $errorMessage = $context === 'history'
            ? 'Riwayat keputusan gagal dimuat.'
            : 'Detail pengajuan gagal dimuat.';

        try {
            return JobVacancy::query()->with($relations)->findOrFail($id);
        } catch (QueryException $exception) {
            return $this->vacancyLoadErrorResponse(
                $request,
                $exception,
                $errorMessage,
                'admin.vacancies.show',
                ['vacancy' => null]
            );
        }
    }

    private function normalizeDecisionNote(Request $request): void
    {
        $rawNote = $request->input('note');
        if (is_string($rawNote)) {
            $trimmedNote = trim($rawNote);
            $request->merge(['note' => $trimmedNote === '' ? null : $trimmedNote]);
        }
    }

    /**
     * @return array{decision: string, note: ?string}
     */
    private function validateDecision(Request $request): array
    {
        return $request->validate([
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
    }

    /**
     * @param  array{decision: string, note?: ?string}  $validated
     */
    private function recordDecision(Request $request, JobVacancy $vacancy, array $validated): VerificationDecision
    {
        return DB::transaction(function () use ($request, $vacancy, $validated): VerificationDecision {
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
    }
}
