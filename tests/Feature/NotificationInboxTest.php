<?php

namespace Tests\Feature;

use App\Models\JobApplication;
use App\Models\JobVacancy;
use App\Models\User;
use App\Models\VerificationDecision;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationInboxTest extends TestCase
{
    use RefreshDatabase;

    public function test_recruitment_workflow_notifies_recipients_and_updates_unread_counts(): void
    {
        $employer = User::factory()->employer()->create();
        $candidate = User::factory()->jobSeeker()->create(['name' => 'Ayu Lestari']);
        $otherEmployer = User::factory()->employer()->create();
        $otherCandidate = User::factory()->jobSeeker()->create();
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $data = [
            'position' => 'Analis Data Uji',
            'location' => 'Bandung',
            'employment_type' => 'Penuh waktu',
            'work_arrangement' => 'Hybrid',
            'description' => 'Mengolah dan menganalisis data.',
            'required_skills' => 'SQL',
            'languages' => 'Bahasa Indonesia',
            'language_levels' => ['Mahir'],
            'experience_requirements' => [['field' => 'Analisis data', 'months' => 12]],
            'education_level' => 'S1',
            'education_field' => 'Sistem Informasi',
        ];

        $this->actingAs($employer)->post(route('employer.drafts.store'), $data)->assertRedirect();
        $vacancy = JobVacancy::query()->sole();
        $this->getJson(route('notifications.count'))->assertExactJson(['unread' => 0, 'unseen_inbox' => 0, 'unread_stage_updates' => 0]);
        $this->post(route('kelola-lowongan.submit', $vacancy->id))->assertRedirect();
        $this->post(route('kelola-lowongan.submit', $vacancy->id))->assertRedirect();
        $this->getJson(route('notifications.count'))->assertExactJson(['unread' => 1, 'unseen_inbox' => 1, 'unread_stage_updates' => 0]);

        $this->actingAs($admin)->patchJson(route('admin.vacancies.decide', $vacancy->id), [
            'decision' => JobVacancy::STATUS_NEEDS_REVISION,
            'decision_note' => 'Mohon perjelas tanggung jawab di perusahaan.',
        ])->assertOk();
        $this->actingAs($employer)->patch(route('employer.drafts.update', $vacancy->id), [
            ...$data,
            'description' => 'Membuat laporan mutu data setiap minggu.',
            'submit_action' => 'resubmit',
        ])->assertRedirect(route('kelola-lowongan.show', $vacancy->id));
        $this->actingAs($admin)->postJson(route('admin.vacancies.approve', $vacancy->id))->assertOk();
        $this->postJson(route('admin.vacancies.approve', $vacancy->id))->assertUnprocessable();
        $this->getJson(route('notifications.count'))->assertForbidden();

        $this->actingAs($candidate);
        $apply = route('jobseeker.vacancies.apply', $vacancy->id);
        $applicationId = $this->postJson($apply)->assertCreated()->json('data.id');
        $this->postJson($apply)->assertUnprocessable();
        $this->getJson(route('notifications.count'))->assertExactJson(['unread' => 1, 'unseen_inbox' => 1, 'unread_stage_updates' => 0]);

        $this->actingAs($employer)->get(route('employer.notifications'))->assertOk()
            ->assertSeeText('Lowongan diajukan')
            ->assertSeeText('Perlu perbaikan')
            ->assertSeeText('Perbaikan lowongan diajukan')
            ->assertSeeText('Lowongan disetujui')
            ->assertSeeText('Pelamar baru')
            ->assertSeeText('Ayu Lestari mengirim lamaran.')
            ->assertSeeText('5 belum dibaca');
        $latestCandidate = $employer->unreadNotifications->firstWhere('data.target', 'candidates');
        $open = route('notifications.open', $latestCandidate->id);

        $this->actingAs($otherEmployer)->post($open)->assertNotFound();
        $this->getJson(route('notifications.count'))->assertExactJson(['unread' => 0, 'unseen_inbox' => 0, 'unread_stage_updates' => 0]);
        $this->actingAs($employer)->post($open)->assertRedirect(route('employer.vacancies.applications', $vacancy->id));
        $this->post($open)->assertRedirect(route('employer.vacancies.applications', $vacancy->id));
        $this->getJson(route('notifications.count'))->assertExactJson(['unread' => 4, 'unseen_inbox' => 0, 'unread_stage_updates' => 0]);

        $update = route('employer.vacancies.applications.update-status', [$vacancy->id, $applicationId]);
        $stage = ['status' => JobApplication::STATUS_INTERVIEW, 'candidate_note' => 'Silakan hadir untuk wawancara pada hari Senin.'];
        $this->patchJson($update, $stage)->assertOk();
        $this->patchJson($update, $stage)->assertOk();

        $this->actingAs($otherCandidate)->get(route('jobseeker.notifikasi'))->assertSeeText('Belum ada notifikasi')
            ->assertDontSeeText('Analis Data Uji');
        $countUrl = route('notifications.count');
        $applicationsUrl = route('jobseeker.applications.status.index');
        $inboxUrl = route('jobseeker.notifikasi');
        $this->actingAs($candidate)->getJson($countUrl)
            ->assertExactJson(['unread' => 2, 'unseen_inbox' => 2, 'unread_stage_updates' => 1]);
        $stageNotice = $candidate->unseenApplicationStageUpdates()->sole();
        $this->get($applicationsUrl)->assertOk();
        $this->getJson($countUrl)->assertExactJson(['unread' => 2, 'unseen_inbox' => 2, 'unread_stage_updates' => 0]);

        $this->get($inboxUrl)->assertOk()
            ->assertSeeText('Lamaran terkirim')
            ->assertSeeText('Tahap seleksi diperbarui')
            ->assertSeeText('Wawancara')
            ->assertSeeText('Silakan hadir untuk wawancara pada hari Senin.')
            ->assertSeeText('2 belum dibaca');
        $this->getJson($countUrl)->assertExactJson(['unread' => 2, 'unseen_inbox' => 0, 'unread_stage_updates' => 0]);
        $this->post(route('notifications.open', $stageNotice->id))
            ->assertRedirect(route('jobseeker.applications.status.show', $applicationId));
        $this->getJson($countUrl)->assertExactJson(['unread' => 1, 'unseen_inbox' => 0, 'unread_stage_updates' => 0]);

        $this->actingAs($employer)->patchJson($update, ['status' => JobApplication::STATUS_ACCEPTED])->assertOk();
        $this->actingAs($candidate)->get($inboxUrl)->assertOk();
        $this->getJson($countUrl)->assertExactJson(['unread' => 2, 'unseen_inbox' => 0, 'unread_stage_updates' => 1]);
        $this->patch(route('notifications.read-all'))->assertRedirect($inboxUrl);
        $this->getJson($countUrl)->assertExactJson(['unread' => 0, 'unseen_inbox' => 0, 'unread_stage_updates' => 1]);
        $this->get($applicationsUrl)->assertOk();
        $this->getJson($countUrl)->assertExactJson(['unread' => 0, 'unseen_inbox' => 0, 'unread_stage_updates' => 0]);
        $this->get(route('jobseeker.notifikasi', ['filter' => 'unread']))->assertOk()
            ->assertSeeText('Tidak ada notifikasi yang belum dibaca');
        $this->get(route('jobseeker.notifikasi'))->assertOk()->assertSeeText('Lamaran terkirim');
    }

    public function test_rejection_creates_a_notification_for_the_vacancy_owner(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $employer = User::factory()->employer()->create();
        $vacancy = JobVacancy::forceCreate([
            'employer_id' => $employer->id,
            'position' => 'Pengajuan Uji',
            'status' => JobVacancy::STATUS_PENDING_VERIFICATION,
        ]);

        $this->actingAs($admin)->patchJson(route('admin.vacancies.decide', $vacancy->id), [
            'decision' => VerificationDecision::DECISION_REJECTED,
            'decision_note' => 'Pengajuan ini tidak memenuhi syarat verifikasi.',
        ])->assertOk();
        $this->actingAs($employer)->get(route('employer.notifications'))->assertOk()
            ->assertSeeText('Pengajuan ditolak')
            ->assertSeeText('Pengajuan ini tidak memenuhi syarat verifikasi.');
        $this->getJson(route('notifications.count'))->assertExactJson(['unread' => 1, 'unseen_inbox' => 0, 'unread_stage_updates' => 0]);
    }
}
