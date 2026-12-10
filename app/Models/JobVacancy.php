<?php

namespace App\Models;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JobVacancy extends Model
{
    public const STATUS_DRAFT = 'draft';

    // SKM-54 can use the same value when a vacancy is submitted for review.
    public const STATUS_PENDING_VERIFICATION = 'pending_verification';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    public const STATUS_NEEDS_REVISION = 'needs_revision';

    public const DECISION_APPROVED = 'approved';

    protected $fillable = ['position', 'description', 'location', 'requirements', 'qualifications', 'required_skills', 'preferred_skills', 'languages', 'language_levels', 'experience_requirements', 'experience_field', 'experience_months', 'education_level', 'education_field', 'employment_type', 'work_arrangement'];

    protected function casts(): array
    {
        return [
            'required_skills' => 'array',
            'preferred_skills' => 'array',
            'languages' => 'array',
            'language_levels' => 'array',
            'experience_requirements' => 'array',
            'verified_at' => 'datetime',
            'published_at' => 'datetime',
        ];
    }

    public function employer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'employer_id');
    }

    public function verifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    /**
     * Determine whether this vacancy is currently awaiting admin verification.
     */
    public function isPendingVerification(): bool
    {
        return $this->status === self::STATUS_PENDING_VERIFICATION;
    }

    /**
     * Determine whether this vacancy satisfies the minimum system requirements for publication.
     */
    public function meetsPublicationRequirements(): bool
    {
        return is_string($this->position) && trim($this->position) !== ''
            && is_string($this->location) && trim($this->location) !== '';
    }

    /**
     * Determine whether this vacancy is active and eligible for public/job-seeker display.
     */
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
