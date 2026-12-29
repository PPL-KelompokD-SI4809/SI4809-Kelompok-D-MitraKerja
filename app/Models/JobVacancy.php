<?php

namespace App\Models;

use App\Notifications\RecruitmentNotification;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Str;

class JobVacancy extends Model
{
    public const STATUS_DRAFT = 'draft';

    // SKM-54 can use the same value when a vacancy is submitted for review.
    public const STATUS_PENDING_VERIFICATION = 'pending_verification';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    public const STATUS_NEEDS_REVISION = 'needs_revision';

    public const DECISION_APPROVED = 'approved';

    /** @var list<string> */
    public const DECISION_STATUSES = [
        self::STATUS_REJECTED,
        self::STATUS_NEEDS_REVISION,
    ];

    public const REVIEWED_STATUSES = [self::STATUS_APPROVED, self::STATUS_NEEDS_REVISION, self::STATUS_REJECTED];

    public const REVIEW_ADMIN = "COALESCE(current_review.admin_id, CASE WHEN job_vacancies.status = 'approved' THEN job_vacancies.verified_by ELSE job_vacancies.reviewed_by END)";

    public const REVIEW_DATE = "COALESCE(current_review.decided_at, CASE WHEN job_vacancies.status = 'approved' THEN job_vacancies.verified_at ELSE job_vacancies.reviewed_at END)";

    /** @var array<string, array{label: string, badge_class: string, panel_class: string, guidance: string}> */
    private const STATUS_META = [
        self::STATUS_DRAFT => [
            'label' => 'Draft',
            'badge_class' => 'border border-slate-200 bg-slate-100 text-slate-700',
            'panel_class' => 'border-slate-200 bg-slate-50 text-slate-800',
            'guidance' => 'Lowongan ini masih berupa draft dan belum diajukan untuk verifikasi Admin. Belum tampil sebagai lowongan aktif.',
        ],
        self::STATUS_PENDING_VERIFICATION => [
            'label' => 'Menunggu verifikasi',
            'badge_class' => 'border border-blue-200 bg-blue-100 text-blue-800',
            'panel_class' => 'border-blue-200 bg-blue-50 text-blue-900',
            'guidance' => 'Menunggu admin memeriksa pengajuan. Lowongan akan tampil setelah disetujui.',
        ],
        self::STATUS_APPROVED => [
            'label' => 'Disetujui',
            'badge_class' => 'border border-green-200 bg-green-50 text-green-800',
            'panel_class' => 'border-green-200 bg-green-50 text-green-900',
            'guidance' => 'Pengajuan lowongan telah disetujui Admin dan tampil sebagai lowongan aktif untuk pencari kerja.',
        ],
        self::STATUS_NEEDS_REVISION => [
            'label' => 'Perlu perbaikan',
            'badge_class' => 'border border-amber-200 bg-amber-100 text-amber-900',
            'panel_class' => 'border-amber-200 bg-amber-50 text-amber-950',
            'guidance' => 'Admin meminta perbaikan pada pengajuan ini. Tinjau catatan Admin sebelum mengajukan kembali. Lowongan belum tampil sebagai lowongan aktif.',
        ],
        self::STATUS_REJECTED => [
            'label' => 'Ditolak',
            'badge_class' => 'border border-red-200 bg-red-50 text-red-800',
            'panel_class' => 'border-red-200 bg-red-50 text-red-900',
            'guidance' => 'Pengajuan lowongan ditolak oleh Admin dan tidak ditampilkan sebagai lowongan aktif. Periksa alasan penolakan pada catatan Admin.',
        ],
    ];

    protected $fillable = ['position', 'description', 'location', 'requirements', 'qualifications', 'required_skills', 'preferred_skills', 'languages', 'language_levels', 'experience_requirements', 'experience_field', 'experience_months', 'education_level', 'education_field', 'employment_type', 'work_arrangement'];

    protected function casts(): array
    {
        return [
            'required_skills' => 'array',
            'preferred_skills' => 'array',
            'languages' => 'array',
            'language_levels' => 'array',
            'experience_requirements' => 'array',
            'reviewed_at' => 'datetime',
            'verified_at' => 'datetime',
            'published_at' => 'datetime',
        ];
    }

    public function employer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'employer_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function verifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function verificationDecisions(): HasMany
    {
        return $this->hasMany(VerificationDecision::class, 'job_vacancy_id')
            ->orderByDesc('decided_at')
            ->orderByDesc('id');
    }

    public function reviewAdmin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'review_admin_id');
    }

    public function scopeWithCurrentReview(Builder $query): Builder
    {
        $decisionId = VerificationDecision::query()->select('id')
            ->whereColumn('job_vacancy_id', 'job_vacancies.id')
            ->whereColumn('decision', 'job_vacancies.status')
            ->latest('decided_at')->latest('id')->limit(1);

        return $query->leftJoin('verification_decisions as current_review', fn (JoinClause $join) => $join
            ->where('current_review.id', '=', $decisionId));
    }

    public function applications(): HasMany
    {
        return $this->hasMany(JobApplication::class, 'job_vacancy_id');
    }

    /**
     * Scope query to only active (approved) vacancies.
     *
     * @param  Builder<JobVacancy>  $query
     * @return Builder<JobVacancy>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_APPROVED);
    }

    /**
     * @param  array{q?: ?string, location?: ?string, employment_type?: ?string, work_arrangement?: ?string}  $filters
     */
    public function scopeFiltered(Builder $query, array $filters): Builder
    {
        if (filled($filters['q'] ?? null)) {
            $pattern = self::containsPattern($filters['q']);
            $query->where(function (Builder $query) use ($pattern) {
                $query->whereRaw("LOWER(position) LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereRaw("LOWER(description) LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereHas('employer.companyProfile', fn ($company) => $company->whereRaw("LOWER(company_name) LIKE ? ESCAPE '!'", [$pattern]));
            });
        }

        if (filled($filters['location'] ?? null)) {
            $query->whereRaw("LOWER(location) LIKE ? ESCAPE '!'", [self::containsPattern($filters['location'])]);
        }

        foreach (['employment_type', 'work_arrangement'] as $field) {
            if (filled($filters[$field] ?? null)) {
                $query->where($field, $filters[$field]);
            }
        }

        return $query;
    }

    private static function containsPattern(string $value): string
    {
        return '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], mb_strtolower(trim($value))).'%';
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_APPROVED;
    }

    public function isEditableByEmployer(): bool
    {
        return in_array($this->status, [self::STATUS_DRAFT, self::STATUS_NEEDS_REVISION], true);
    }

    public function isPendingVerification(): bool
    {
        return $this->status === self::STATUS_PENDING_VERIFICATION;
    }

    public function meetsPublicationRequirements(): bool
    {
        return is_string($this->position) && trim($this->position) !== ''
            && is_string($this->location) && trim($this->location) !== '';
    }

    public function isPublished(): bool
    {
        return $this->status === self::STATUS_APPROVED
            && $this->verification_decision === self::DECISION_APPROVED
            && $this->verified_at !== null
            && $this->published_at !== null
            && $this->meetsPublicationRequirements();
    }

    /**
     * Scope query to only active vacancies that satisfy all publication rules.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query
            ->where('status', self::STATUS_APPROVED)
            ->where('verification_decision', self::DECISION_APPROVED)
            ->whereNotNull('verified_at')
            ->whereNotNull('published_at')
            ->whereNotNull('position')
            ->where('position', '!=', '')
            ->whereNotNull('location')
            ->where('location', '!=', '');
    }

    /**
     * Record an admin approval decision and publish the vacancy when eligible.
     *
     * @throws AuthorizationException
     */
    public function approveBy(User $admin): bool
    {
        if (! $admin->isAdmin()) {
            throw new AuthorizationException('Hanya Admin berwenang yang dapat menyetujui lowongan.');
        }

        if (! $this->isPendingVerification() || ! $this->meetsPublicationRequirements()) {
            return false;
        }

        $now = now();

        $this->status = self::STATUS_APPROVED;
        $this->verified_by = $admin->id;
        $this->verification_decision = self::DECISION_APPROVED;
        $this->verified_at = $now;
        $this->published_at = $this->published_at ?? $now;

        return $this->save();
    }

    /** Record a rejection or revision request and its audit history. */
    public function decideBy(User $admin, string $decision, string $note): void
    {
        $decidedAt = now();

        $this->status = $decision;
        $this->decision_note = $note;
        $this->reviewed_by = $admin->id;
        $this->reviewed_at = $decidedAt;
        $this->save();

        $this->verificationDecisions()->create([
            'admin_id' => $admin->id,
            'decision' => $decision,
            'note' => $note,
            'decided_at' => $decidedAt,
        ]);
    }

    /** Notify the vacancy's employer about a recorded verification decision. */
    public function notifyVerification(VerificationDecision $decision): void
    {
        $this->employer?->notifyNow(RecruitmentNotification::verification(
            $this->position,
            $this->id,
            $decision->decision,
            $decision->note,
        ));
    }

    /**
     * Return explicitly saved work type labels without inferring defaults.
     *
     * @return list<string>
     */
    public function workTypeLabels(): array
    {
        return array_values(array_filter([
            $this->employment_type,
            $this->work_arrangement,
        ], fn (?string $value): bool => is_string($value) && trim($value) !== ''));
    }

    /**
     * Return a formatted summary of saved work type labels, or null if unset.
     */
    public function workTypeSummary(): ?string
    {
        $labels = $this->workTypeLabels();

        return $labels !== [] ? implode(' · ', $labels) : null;
    }

    /**
     * Return presentation metadata and follow-up guidance for a vacancy status.
     *
     * @return array{label: string, badge_class: string, panel_class: string, guidance: string}
     */
    public static function statusMeta(?string $status): array
    {
        return self::STATUS_META[$status] ?? [
            'label' => Str::headline((string) $status) ?: 'Status belum tersedia',
            'badge_class' => 'border border-slate-200 bg-slate-100 text-slate-700',
            'panel_class' => 'border-slate-200 bg-slate-50 text-slate-800',
            'guidance' => 'Status pengajuan belum memiliki keterangan tindak lanjut.',
        ];
    }

    public function decisionNote(): ?string
    {
        if (! is_string($this->decision_note)) {
            return null;
        }

        $trimmed = trim($this->decision_note);

        return $trimmed !== '' ? $trimmed : null;
    }
}
