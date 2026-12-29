<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;
use LogicException;

class VerificationDecision extends Model
{
    public const DECISION_APPROVED = 'approved';

    public const DECISION_REJECTED = 'rejected';

    public const DECISION_NEEDS_REVISION = 'needs_revision';

    /** @var list<string> */
    public const DECISIONS = [
        self::DECISION_APPROVED,
        self::DECISION_REJECTED,
        self::DECISION_NEEDS_REVISION,
    ];

    public $timestamps = false;

    protected $fillable = [
        'job_vacancy_id',
        'admin_id',
        'decision',
        'note',
        'decided_at',
    ];

    protected function casts(): array
    {
        return [
            'decided_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::created(function (self $decision): void {
            $decision->jobVacancy?->notifyVerification($decision);
        });

        static::updating(function (): never {
            throw new LogicException('Riwayat keputusan verifikasi bersifat permanen dan tidak dapat diubah.');
        });

        static::deleting(function (): never {
            throw new LogicException('Riwayat keputusan verifikasi bersifat permanen dan tidak dapat dihapus.');
        });
    }

    public function jobVacancy(): BelongsTo
    {
        return $this->belongsTo(JobVacancy::class, 'job_vacancy_id');
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_id');
    }

    public function decisionLabel(): string
    {
        return match ($this->decision) {
            self::DECISION_APPROVED => 'Disetujui',
            self::DECISION_REJECTED => 'Ditolak',
            self::DECISION_NEEDS_REVISION => 'Perlu perbaikan',
            default => (string) $this->decision,
        };
    }

    public function badgeClass(): string
    {
        return match ($this->decision) {
            self::DECISION_APPROVED => 'bg-green-50 text-green-800',
            self::DECISION_REJECTED => 'bg-red-50 text-red-800',
            self::DECISION_NEEDS_REVISION => 'bg-amber-100 text-amber-900',
            default => 'bg-slate-100 text-slate-700',
        };
    }

    /**
     * Format a collection of decision records for API/JSON history responses.
     *
     * @param  Collection<int, self>  $decisions
     * @return Collection<int, array<string, mixed>>
     */
    public static function historyList(Collection $decisions): Collection
    {
        return $decisions->map(fn (self $decision): array => $decision->toHistoryArray())->values();
    }

    /**
     * Format the decision record consistently for API/JSON responses.
     *
     * @return array<string, mixed>
     */
    public function toHistoryArray(): array
    {
        return [
            'id' => $this->id,
            'job_vacancy_id' => $this->job_vacancy_id,
            'decision' => $this->decision,
            'decision_label' => $this->decisionLabel(),
            'note' => $this->note,
            'decided_at' => $this->decided_at?->toIso8601String(),
        ];
    }
}
