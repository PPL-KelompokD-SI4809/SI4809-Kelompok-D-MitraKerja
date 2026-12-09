<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JobVacancy extends Model
{
    // SKM-54 can use the same value when a vacancy is submitted for review.
    public const STATUS_PENDING_VERIFICATION = 'pending_verification';

    protected $fillable = ['position', 'description', 'location', 'requirements', 'qualifications', 'required_skills', 'preferred_skills', 'languages', 'language_levels', 'experience_requirements', 'experience_field', 'experience_months', 'education_level', 'education_field', 'employment_type', 'work_arrangement'];

    public function employer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'employer_id');
    }

    protected function casts(): array
    {
        return ['required_skills' => 'array', 'preferred_skills' => 'array', 'languages' => 'array', 'language_levels' => 'array', 'experience_requirements' => 'array'];
    }

    public function employer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'employer_id');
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
