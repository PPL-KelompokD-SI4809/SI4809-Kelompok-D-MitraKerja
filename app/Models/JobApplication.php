<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JobApplication extends Model
{
    public const STATUS_SUBMITTED = 'submitted';

    public const STATUS_PROCESSING = 'processing';

    public const STATUS_INTERVIEW = 'interview';

    public const STATUS_ACCEPTED = 'accepted';

    public const STATUS_REJECTED = 'rejected';

    /** @var array<string, array{label: string, badge: string}> */
    public const STATUS_MAP = [
        self::STATUS_SUBMITTED => [
            'label' => 'Dikirim',
            'badge' => 'border-slate-200 bg-slate-100 text-slate-700',
        ],
        self::STATUS_PROCESSING => [
            'label' => 'Diproses',
            'badge' => 'border-blue-200 bg-blue-100 text-[#0B5FD8]',
        ],
        self::STATUS_INTERVIEW => [
            'label' => 'Wawancara',
            'badge' => 'border-amber-200 bg-amber-100 text-amber-900',
        ],
        self::STATUS_ACCEPTED => [
            'label' => 'Diterima',
            'badge' => 'border-emerald-200 bg-[#DDF6EA] text-emerald-900',
        ],
        self::STATUS_REJECTED => [
            'label' => 'Ditolak',
            'badge' => 'border-rose-200 bg-rose-100 text-rose-800',
        ],
    ];

    /**
     * Columns safe to select when presenting application status to the candidate.
     * Excludes internal_notes so internal company notes are never fetched for candidate views.
     *
     * @var list<string>
     */
    public const CANDIDATE_COLUMNS = [
        'id',
        'job_vacancy_id',
        'user_id',
        'status',
        'status_updated_at',
        'candidate_note',
        'created_at',
        'updated_at',
    ];

    protected $fillable = [
        'job_vacancy_id',
        'user_id',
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
            'status_updated_at' => 'datetime',
        ];
    }

    public function jobVacancy(): BelongsTo
    {
        return $this->belongsTo(JobVacancy::class, 'job_vacancy_id');
    }

    public function jobSeeker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Resolve display label and badge classes for the current selection status.
     *
     * @return array{label: string, badge: string}
     */
    public function statusMeta(): array
    {
        $normalized = strtolower(trim((string) $this->status));

        if (isset(self::STATUS_MAP[$normalized])) {
            return self::STATUS_MAP[$normalized];
        }

        // Also support Indonesian status values if stored directly by company.
        foreach (self::STATUS_MAP as $meta) {
            if (strtolower($meta['label']) === $normalized) {
                return $meta;
            }
        }

        return self::STATUS_MAP[self::STATUS_SUBMITTED];
    }

    public function hasStatusUpdate(): bool
    {
        return $this->status_updated_at !== null;
    }
}
