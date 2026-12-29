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
        return self::make('Lamaran terkirim', $application->jobVacancy?->position,
            'Lamaran Anda sudah masuk dan dapat ditinjau oleh perusahaan.', 'application', $application->id, 'cv', 'info');
    }

    public static function newCandidate(JobApplication $application): self
    {
        $name = $application->jobSeeker?->name ?: 'Seorang pencari kerja';

        return self::make('Pelamar baru', $application->jobVacancy?->position,
            $name.' mengirim lamaran.', 'candidates', $application->job_vacancy_id, 'person', 'info');
    }

    public static function selectionUpdated(JobApplication $application, bool $stageChanged): self
    {
        $status = $application->statusMeta();

        return self::make(
            $stageChanged ? self::STAGE_UPDATED_TITLE : 'Pesan perusahaan diperbarui',
            $application->jobVacancy?->position, $application->candidate_note,
            'application', $application->id, 'about',
            match ($status['value']) {
                JobApplication::STATUS_ACCEPTED => 'success',
                JobApplication::STATUS_INTERVIEW => 'warning',
                JobApplication::STATUS_REJECTED => 'danger',
                default => 'info',
            },
            $status['label'],
        );
    }

    public static function vacancySubmitted(JobVacancy $vacancy, bool $resubmitted = false): self
    {
        return self::make($resubmitted ? 'Perbaikan lowongan diajukan' : 'Lowongan diajukan', $vacancy->position,
            'Pengajuan Anda masuk antrean verifikasi admin.', 'vacancy', $vacancy->id, 'cv', 'info');
    }

    public static function verification(?string $position, int $vacancy, string $decision, ?string $note): self
    {
        [$title, $message, $icon, $tone] = match ($decision) {
            VerificationDecision::DECISION_APPROVED => ['Lowongan disetujui', 'Admin menyetujui pengajuan Anda.', 'about', 'success'],
            VerificationDecision::DECISION_NEEDS_REVISION => ['Perlu perbaikan', 'Admin meminta perbaikan sebelum pengajuan diterbitkan.', 'edit', 'warning'],
            VerificationDecision::DECISION_REJECTED => ['Pengajuan ditolak', 'Admin menolak pengajuan lowongan Anda.', 'about', 'danger'],
            default => ['Verifikasi diperbarui', 'Admin telah meninjau pengajuan Anda.', 'about', 'info'],
        };

        return self::make($title, $position, $note ?: $message, 'vacancy', $vacancy, $icon, $tone);
    }

    private static function make(string $title, ?string $position, ?string $message, string $target,
        int $recordId, string $icon, string $tone, ?string $status = null): self
    {
        return new self([
            'title' => $title,
            'position' => $position ?: 'Lowongan',
            'message' => $message,
            'target' => $target,
            'record_id' => $recordId,
            'icon' => $icon,
            'tone' => $tone,
            'status' => $status,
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
