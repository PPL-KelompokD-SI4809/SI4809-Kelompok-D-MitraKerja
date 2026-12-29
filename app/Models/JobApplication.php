<?php

namespace App\Models;

use App\Enums\ApplicationStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JobApplication extends Model
{
    public const STATUS_SUBMITTED = ApplicationStatus::SUBMITTED->value;

    public const STATUS_PROCESSED = ApplicationStatus::PROCESSED->value;

    public const STATUS_PROCESSING = ApplicationStatus::PROCESSED->value;

    public const STATUS_INTERVIEW = ApplicationStatus::INTERVIEW->value;

    public const STATUS_ACCEPTED = ApplicationStatus::ACCEPTED->value;

    public const STATUS_REJECTED = ApplicationStatus::REJECTED->value;

    /**
     * Columns safe to select when presenting application status to the candidate.
     * Excludes internal_notes so internal company notes are never fetched for candidate views.
     *
     * @var list<string>
     */
    public const CANDIDATE_COLUMNS = [
        'id',
        'job_vacancy_id',
        'job_seeker_id',
        'status',
        'status_updated_at',
        'candidate_note',
        'submitted_at',
        'created_at',
        'updated_at',
    ];

    protected $fillable = [
        'job_vacancy_id',
        'job_seeker_id',
        'cover_letter',
        'status',
        'status_updated_at',
        'candidate_note',
    ];

    protected $hidden = [
        'internal_notes',
    ];

    protected function casts(): array
    {
        return [
            'submitted_at' => 'datetime',
            'status_updated_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $application): void {
            if (! is_string($application->status) || trim($application->status) === '') {
                $application->status = self::STATUS_SUBMITTED;
            }

            if ($application->submitted_at === null) {
                $application->submitted_at = now();
            }
        });
    }

    /** Create an application for the supplied job seeker. */
    public static function submitFor(User $jobSeeker, array $attributes): self
    {
        return $jobSeeker->jobApplications()->create([
            'job_vacancy_id' => (int) $attributes['job_vacancy_id'],
            'cover_letter' => $attributes['cover_letter'] ?? null,
        ]);
    }

    /**
     * Update the selection status and optional candidate note.
     */
    public function updateSelectionStatus(string $status, ?string $candidateNote = null, bool $hasCandidateNote = false): void
    {
        $this->status = $status;
        $this->status_updated_at = now();

        if ($hasCandidateNote) {
            $note = is_string($candidateNote) ? trim($candidateNote) : null;
            $this->candidate_note = $note !== '' ? $note : null;
        }

        $this->save();
    }

    public function jobVacancy(): BelongsTo
    {
        return $this->belongsTo(JobVacancy::class, 'job_vacancy_id');
    }

    public function jobSeeker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'job_seeker_id');
    }

    public function statusEnum(): ?ApplicationStatus
    {
        return is_string($this->status) ? ApplicationStatus::tryFrom($this->status) : null;
    }

    public function hasStatusUpdate(): bool
    {
        return $this->status_updated_at !== null;
    }

    /**
     * Return status label and badge class aligned with Design.md.
     *
     * @return array{value: string, label: string, badge_class: string}
     */
    public function statusMeta(): array
    {
        $enum = $this->statusEnum();

        if ($enum !== null) {
            return $enum->meta();
        }

        return [
            'value' => (string) $this->status,
            'label' => 'Status belum tersedia',
            'badge_class' => 'border border-slate-200 bg-slate-100 text-slate-700',
        ];
    }

    /**
     * Determine whether the given user is authorized to view this application.
     */
    public function canBeViewedBy(User $user): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isJobSeeker()) {
            return $this->job_seeker_id === $user->id;
        }

        if ($user->isEmployer()) {
            return $this->jobVacancy?->employer_id === $user->id;
        }

        return false;
    }

    /**
     * Scope applications belonging to a specific job seeker.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeForJobSeeker(Builder $query, User $jobSeeker): Builder
    {
        return $query->where('job_seeker_id', $jobSeeker->id);
    }

    /**
     * Scope applications for vacancies owned by a specific employer.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeForEmployer(Builder $query, User $employer): Builder
    {
        return $query->whereHas('jobVacancy', function (Builder $vacancyQuery) use ($employer): void {
            $vacancyQuery->where('employer_id', $employer->id);
        });
    }

    public function vacancyCompanyName(?string $default = null): ?string
    {
        $employer = $this->jobVacancy?->employer;
        $companyName = $employer?->companyProfile?->company_name;

        return $companyName ?? $employer?->name ?? $default;
    }

    /**
     * Format the application record for job seeker and employer consumers.
     *
     * @return array<string, mixed>
     */
    public function toSummaryArray(): array
    {
        $meta = $this->statusMeta();

        return [
            'id' => $this->id,
            'job_vacancy_id' => $this->job_vacancy_id,
            'job_seeker_id' => $this->job_seeker_id,
            'status' => $meta['value'],
            'status_label' => $meta['label'],
            'status_updated_at' => $this->status_updated_at?->toIso8601String(),
            'candidate_note' => $this->candidate_note,
            'cover_letter' => $this->cover_letter,
            'submitted_at' => $this->submitted_at?->toIso8601String(),
            'vacancy' => $this->vacancySummary(),
            'job_seeker' => $this->jobSeekerSummary(),
        ];
    }

    /** @return array<string, mixed>|null */
    private function vacancySummary(): ?array
    {
        $vacancy = $this->relationLoaded('jobVacancy') ? $this->jobVacancy : null;
        if (! $vacancy) {
            return null;
        }

        return [
            'id' => $vacancy->id,
            'position' => $vacancy->position,
            'location' => $vacancy->location,
            'employment_type' => $vacancy->employment_type,
            'work_arrangement' => $vacancy->work_arrangement,
            'company_name' => $this->vacancyCompanyName(),
        ];
    }

    /** @return array<string, mixed>|null */
    private function jobSeekerSummary(): ?array
    {
        $seeker = $this->relationLoaded('jobSeeker') ? $this->jobSeeker : null;
        if (! $seeker) {
            return null;
        }

        return [
            'id' => $seeker->id,
            'name' => $seeker->name,
            'email' => $seeker->email,
        ];
    }
}
