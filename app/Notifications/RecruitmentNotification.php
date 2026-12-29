<?php

namespace App\Notifications;

use App\Models\JobApplication;
use App\Models\JobVacancy;
use App\Models\VerificationDecision;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

class RecruitmentNotification extends Notification
{
    public const STAGE_UPDATED_TITLE = 'Tahap seleksi diperbarui';

    private function __construct(private readonly array $data)
    {
        $this->id = (string) Str::uuid7();
    }

    public static function applicationSent(JobApplication $application): self
    {
        return self::make([
            'title' => 'Lamaran terkirim',
            'position' => $application->jobVacancy?->position,
            'message' => 'Lamaran Anda sudah masuk dan dapat ditinjau oleh perusahaan.',
            'target' => 'application',
            'record_id' => $application->id,
            'icon' => 'cv',
            'tone' => 'info',
        ]);
    }

    public static function newCandidate(JobApplication $application): self
    {
        $name = $application->jobSeeker?->name ?: 'Seorang pencari kerja';

        return self::make([
            'title' => 'Pelamar baru',
            'position' => $application->jobVacancy?->position,
            'message' => $name.' mengirim lamaran.',
            'target' => 'candidates',
            'record_id' => $application->job_vacancy_id,
            'icon' => 'person',
            'tone' => 'info',
        ]);
    }

    public static function selectionUpdated(JobApplication $application, bool $stageChanged): self
    {
        $status = $application->statusMeta();

        return self::make([
            'title' => $stageChanged ? self::STAGE_UPDATED_TITLE : 'Pesan perusahaan diperbarui',
            'position' => $application->jobVacancy?->position,
            'message' => $application->candidate_note,
            'target' => 'application',
            'record_id' => $application->id,
            'icon' => 'about',
            'tone' => match ($status['value']) {
                JobApplication::STATUS_ACCEPTED => 'success',
                JobApplication::STATUS_INTERVIEW => 'warning',
                JobApplication::STATUS_REJECTED => 'danger',
                default => 'info',
            },
            'status' => $status['label'],
        ]);
    }

    public static function vacancySubmitted(JobVacancy $vacancy, bool $resubmitted = false): self
    {
        return self::make([
            'title' => $resubmitted ? 'Perbaikan lowongan diajukan' : 'Lowongan diajukan',
            'position' => $vacancy->position,
            'message' => 'Pengajuan Anda masuk antrean verifikasi admin.',
            'target' => 'vacancy',
            'record_id' => $vacancy->id,
            'icon' => 'cv',
            'tone' => 'info',
        ]);
    }

    public static function verification(VerificationDecision $decision): self
    {
        $vacancy = $decision->jobVacancy;
        [$title, $message, $icon, $tone] = match ($decision->decision) {
            VerificationDecision::DECISION_APPROVED => ['Lowongan disetujui', 'Admin menyetujui pengajuan Anda.', 'about', 'success'],
            VerificationDecision::DECISION_NEEDS_REVISION => ['Perlu perbaikan', 'Admin meminta perbaikan sebelum pengajuan diterbitkan.', 'edit', 'warning'],
            VerificationDecision::DECISION_REJECTED => ['Pengajuan ditolak', 'Admin menolak pengajuan lowongan Anda.', 'about', 'danger'],
            default => ['Verifikasi diperbarui', 'Admin telah meninjau pengajuan Anda.', 'about', 'info'],
        };

        return self::make([
            'title' => $title,
            'position' => $vacancy?->position,
            'message' => $decision->note ?: $message,
            'target' => 'vacancy',
            'record_id' => (int) ($vacancy?->id ?? $decision->job_vacancy_id),
            'icon' => $icon,
            'tone' => $tone,
        ]);
    }

    /** @param array<string, mixed> $payload */
    private static function make(array $payload): self
    {
        return new self([
            'title' => $payload['title'],
            'position' => ($payload['position'] ?? null) ?: 'Lowongan',
            'message' => $payload['message'] ?? null,
            'target' => $payload['target'],
            'record_id' => $payload['record_id'],
            'icon' => $payload['icon'],
            'tone' => $payload['tone'],
            'status' => $payload['status'] ?? null,
        ]);
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return $this->data;
    }
}
