<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JobVacancy extends Model
{
    public const STATUS_DRAFT = 'draft';

    // SKM-54 can use the same value when a vacancy is submitted for review.
    public const STATUS_PENDING_VERIFICATION = 'pending_verification';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    public const STATUS_NEEDS_REVISION = 'needs_revision';

    /** @var list<string> */
    public const DECISION_STATUSES = [
        self::STATUS_REJECTED,
        self::STATUS_NEEDS_REVISION,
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

    public function verificationDecisions(): HasMany
    {
        return $this->hasMany(VerificationDecision::class, 'job_vacancy_id')
            ->orderByDesc('decided_at')
            ->orderByDesc('id');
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

    public function isActive(): bool
    {
        return $this->status === self::STATUS_APPROVED;
    }

    public function isEditableByEmployer(): bool
    {
        return in_array($this->status, [self::STATUS_DRAFT, self::STATUS_NEEDS_REVISION], true);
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
}
