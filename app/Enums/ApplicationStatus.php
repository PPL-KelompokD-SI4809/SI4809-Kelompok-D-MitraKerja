<?php

namespace App\Enums;

enum ApplicationStatus: string
{
    case SUBMITTED = 'submitted';
    case PROCESSED = 'processed';
    case INTERVIEW = 'interview';
    case ACCEPTED = 'accepted';
    case REJECTED = 'rejected';

    /**
     * Get all valid application status values.
     *
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * Return a human-readable Indonesian label aligned with Design.md.
     */
    public function label(): string
    {
        return match ($this) {
            self::SUBMITTED => 'Dikirim',
            self::PROCESSED => 'Diproses',
            self::INTERVIEW => 'Wawancara',
            self::ACCEPTED => 'Diterima',
            self::REJECTED => 'Ditolak',
        };
    }

    /**
     * Return Tailwind badge styling aligned with Design.md.
     */
    public function badgeClass(): string
    {
        return match ($this) {
            self::SUBMITTED => 'border border-slate-200 bg-slate-100 text-slate-700',
            self::PROCESSED => 'border border-blue-200 bg-blue-100 text-blue-800',
            self::INTERVIEW => 'border border-amber-200 bg-amber-100 text-amber-900',
            self::ACCEPTED => 'border border-green-200 bg-green-50 text-green-800',
            self::REJECTED => 'border border-red-200 bg-red-50 text-red-800',
        };
    }

    /**
     * Return presentation metadata for the status.
     *
     * @return array{value: string, label: string, badge_class: string}
     */
    public function meta(): array
    {
        return [
            'value' => $this->value,
            'label' => $this->label(),
            'badge_class' => $this->badgeClass(),
        ];
    }
}
