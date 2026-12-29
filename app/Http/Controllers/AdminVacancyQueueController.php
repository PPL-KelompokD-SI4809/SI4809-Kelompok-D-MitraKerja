<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\HandlesVacancyLoadErrors;
use App\Models\JobVacancy;
use App\Models\User;
use App\Models\VerificationDecision;
use App\Support\ListingPeriod;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminVacancyQueueController extends Controller
{
    use HandlesVacancyLoadErrors;

    public const REVIEW_TIMEZONE = ListingPeriod::TIMEZONE;

    public function index(Request $request): View|Response|JsonResponse
    {
        $filters = $this->queueFilters($request);
        $viewData = ['filters' => $filters, 'periodOptions' => ListingPeriod::OPTIONS, 'reviewTimezone' => self::REVIEW_TIMEZONE];

        try {
            $vacancies = $this->buildQueueQuery($filters)->paginate(15)->appends($filters);
        } catch (QueryException $exception) {
            return $this->vacancyLoadErrorResponse(
                $request,
                $exception,
                'Antrean pengajuan gagal dimuat.',
                'admin.vacancies.queue',
                $viewData + ['vacancies' => null]
            );
        }

        if ($request->wantsJson()) {
            return response()->json($vacancies);
        }

        return view('admin.vacancies.queue', $viewData + compact('vacancies'));
    }

    public function submissions(Request $request): View|Response
    {
        $filters = $this->reviewedFilters($request);
        $viewData = [
            'reviewed' => true,
            'filters' => $filters,
            'statusOptions' => JobVacancy::REVIEWED_STATUSES,
            'periodOptions' => ListingPeriod::OPTIONS,
            'reviewTimezone' => self::REVIEW_TIMEZONE,
        ];

        try {
            $vacancies = $this->buildSubmissionsQuery($request, $filters)->paginate(15)->appends($filters);
        } catch (QueryException $exception) {
            return $this->vacancyLoadErrorResponse(
                $request,
                $exception,
                'Daftar pengajuan gagal dimuat.',
                'admin.vacancies.queue',
                $viewData + ['vacancies' => null]
            );
        }

        return view('admin.vacancies.queue', $viewData + compact('vacancies'));
    }

    public function show(Request $request, int $id): View|Response|JsonResponse
    {
        $rawPage = $request->query('page');
        $queuePage = is_string($rawPage) && ctype_digit($rawPage) && (int) $rawPage > 1 ? (int) $rawPage : null;
        $filters = $request->query('from') === 'submissions' ? $this->reviewedFilters($request) : $this->queueFilters($request);

        try {
            $vacancy = JobVacancy::query()
                ->with(['employer.companyProfile', 'reviewer', 'verificationDecisions'])
                ->findOrFail($id);
        } catch (QueryException $exception) {
            return $this->vacancyLoadErrorResponse(
                $request,
                $exception,
                'Detail pengajuan gagal dimuat.',
                'admin.vacancies.show',
                ['vacancy' => null, 'queuePage' => $queuePage, 'filters' => $filters]
            );
        }

        if ($request->wantsJson()) {
            return response()->json($vacancy);
        }

        return view('admin.vacancies.show', compact('vacancy', 'queuePage', 'filters'));
    }

    public function approve(Request $request, int $id): RedirectResponse|JsonResponse
    {
        $admin = $request->user();
        if (! $admin || ! $admin->isAdmin()) {
            abort(403, 'Hanya Admin berwenang yang dapat menyetujui lowongan.');
        }

        $validated = $this->validateApproval($request);

        try {
            $vacancy = $this->executeApproval($id, $admin, $validated['approval_note'] ?? null);
        } catch (QueryException $exception) {
            report($exception);

            return $this->approvalErrorResponse($request, 'Persetujuan lowongan gagal disimpan.', 503);
        }

        if (is_string($vacancy)) {
            return $this->approvalErrorResponse($request, $vacancy, 422);
        }

        if ($request->wantsJson()) {
            return response()->json([
                'message' => 'Lowongan berhasil disetujui dan siap dipublikasikan.',
                'vacancy' => $vacancy->fresh(),
            ]);
        }

        return redirect()
            ->route('admin.vacancies.queue', $this->queueFilters($request))
            ->with('success', 'Lowongan berhasil disetujui dan dipublikasikan.');
    }

    public function decide(Request $request, int $id): RedirectResponse|JsonResponse
    {
        $vacancy = JobVacancy::query()->findOrFail($id);
        if (! $vacancy->isPendingVerification()) {
            return $this->decisionConflict($request);
        }

        $validated = $this->validateDecisionRequest($request);
        $vacancy = $this->executeDecision($id, $request->user(), $validated);
        if ($vacancy === null) {
            return $this->decisionConflict($request);
        }

        $successMessage = $vacancy->status === JobVacancy::STATUS_REJECTED
            ? 'Pengajuan lowongan ditolak dan alasan telah disimpan.'
            : 'Permintaan perbaikan lowongan dan catatan telah dikirim ke perusahaan.';

        if ($request->wantsJson()) {
            return response()->json([
                'message' => $successMessage,
                'vacancy' => $vacancy->fresh(),
            ]);
        }

        return redirect()->route('admin.vacancies.queue', $this->queueFilters($request))->with('success', $successMessage);
    }

    /**
     * @param  array<string, string>  $filters
     */
    private function buildQueueQuery(array $filters): Builder
    {
        $query = JobVacancy::query()
            ->with('employer.companyProfile')
            ->where('status', JobVacancy::STATUS_PENDING_VERIFICATION);

        if (isset($filters['period'])) {
            [$start, $end] = ListingPeriod::bounds($filters['period']);
            $query->where('updated_at', '>=', $start)->where('updated_at', '<', $end);
        }

        $direction = isset($filters['order']) ? 'desc' : 'asc';

        return $query->orderBy('updated_at', $direction)->orderBy('id', $direction);
    }

    /**
     * @param  array<string, string>  $filters
     */
    private function buildSubmissionsQuery(Request $request, array $filters): Builder
    {
        $decisionDate = DB::raw('COALESCE('.JobVacancy::REVIEW_DATE.', job_vacancies.updated_at)');

        $query = JobVacancy::query()->withCurrentReview()
            ->select('job_vacancies.*')
            ->selectRaw(JobVacancy::REVIEW_ADMIN.' AS review_admin_id, '.JobVacancy::REVIEW_DATE.' AS review_decided_at')
            ->withCasts(['review_decided_at' => 'datetime'])
            ->with(['employer.companyProfile', 'reviewAdmin:id,email'])
            ->whereIn('job_vacancies.status', isset($filters['status']) ? [$filters['status']] : JobVacancy::REVIEWED_STATUSES);

        if (isset($filters['period'])) {
            [$start, $end] = ListingPeriod::bounds($filters['period']);
            $query->where($decisionDate, '>=', $start)->where($decisionDate, '<', $end);
        }
        if (isset($filters['reviewer'])) {
            $query->where(DB::raw(JobVacancy::REVIEW_ADMIN), $request->user()->id);
        }
        if (isset($filters['company'])) {
            $pattern = '%'.strtr(Str::lower($filters['company']), ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
            $query->whereHas('employer.companyProfile', fn ($company) => $company
                ->whereRaw("LOWER(company_name) LIKE ? ESCAPE '!'", [$pattern]));
        }

        return $query->orderByDesc($decisionDate)->latest('job_vacancies.id');
    }

    private function reviewedFilters(Request $request): array
    {
        $status = $request->query('status');
        $company = $request->query('company');
        $filters = [];

        if (in_array($status, JobVacancy::REVIEWED_STATUSES, true)) {
            $filters['status'] = $status;
        }
        $filters += $this->periodFilter($request);
        if (is_string($company) && trim($company) !== '') {
            $filters['company'] = Str::substr(trim($company), 0, 255);
        }
        if ($request->query('reviewer') === 'me') {
            $filters['reviewer'] = 'me';
        }

        return $filters;
    }

    private function queueFilters(Request $request): array
    {
        $filters = $this->periodFilter($request);
        if ($request->query('order') === 'newest') {
            $filters['order'] = 'newest';
        }

        return $filters;
    }

    private function periodFilter(Request $request): array
    {
        $period = ListingPeriod::selected($request->query('period'));

        return $period === null ? [] : ['period' => $period];
    }

    /**
     * @return array{approval_note?: ?string}
     */
    private function validateApproval(Request $request): array
    {
        return $request->validate([
            'approval_note' => ['nullable', 'string', 'max:2000'],
        ], [
            'approval_note.string' => 'Catatan tambahan harus berupa teks.',
            'approval_note.max' => 'Catatan tambahan maksimal 2000 karakter.',
        ]);
    }

    private function executeApproval(int $id, User $admin, ?string $note): JobVacancy|string
    {
        return DB::transaction(function () use ($id, $admin, $note): JobVacancy|string {
            $vacancy = JobVacancy::query()->lockForUpdate()->findOrFail($id);
            if (! $vacancy->isPendingVerification()) {
                return 'Pengajuan lowongan tidak dalam status menunggu verifikasi.';
            }
            if (! $vacancy->meetsPublicationRequirements()) {
                return 'Lowongan belum memenuhi syarat publikasi.';
            }

            $vacancy->approveBy($admin);

            VerificationDecision::create([
                'job_vacancy_id' => $vacancy->id,
                'admin_id' => $admin->id,
                'decision' => VerificationDecision::DECISION_APPROVED,
                'note' => $note,
                'decided_at' => $vacancy->verified_at ?? now(),
            ]);

            return $vacancy;
        }, 3);
    }

    private function approvalErrorResponse(Request $request, string $message, int $status): RedirectResponse|JsonResponse
    {
        if ($request->wantsJson()) {
            return response()->json(['message' => $message], $status);
        }

        return redirect()
            ->route('admin.vacancies.queue', $this->queueFilters($request))
            ->with('error', $message);
    }

    /**
     * @return array{decision: string, decision_note: string}
     */
    private function validateDecisionRequest(Request $request): array
    {
        return $request->validate([
            'decision' => ['required', 'string', Rule::in(JobVacancy::DECISION_STATUSES)],
            'decision_note' => ['required', 'string', 'min:10', 'max:2000'],
        ], [
            'decision.required' => 'Pilih keputusan untuk pengajuan lowongan.',
            'decision.in' => 'Pilihan keputusan tidak valid.',
            'decision_note.required' => 'Alasan atau catatan tindak lanjut wajib diisi.',
            'decision_note.min' => 'Alasan atau catatan minimal 10 karakter agar dapat ditindaklanjuti.',
            'decision_note.max' => 'Alasan atau catatan maksimal 2000 karakter.',
        ]);
    }

    /**
     * @param  array{decision: string, decision_note: string}  $validated
     */
    private function executeDecision(int $id, User $admin, array $validated): ?JobVacancy
    {
        return DB::transaction(function () use ($id, $admin, $validated): ?JobVacancy {
            $vacancy = JobVacancy::query()->lockForUpdate()->findOrFail($id);
            if (! $vacancy->isPendingVerification()) {
                return null;
            }
            $vacancy->decideBy($admin, $validated['decision'], trim($validated['decision_note']));

            return $vacancy;
        }, 3);
    }

    private function decisionConflict(Request $request): RedirectResponse|JsonResponse
    {
        $message = 'Keputusan hanya dapat diberikan untuk pengajuan yang sedang menunggu verifikasi.';

        return $request->wantsJson()
            ? response()->json(['message' => $message], 422)
            : back()->withErrors(['decision' => $message]);
    }
}
