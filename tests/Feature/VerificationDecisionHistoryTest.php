<?php

namespace Tests\Feature;

use App\Models\JobVacancy;
use App\Models\User;
use App\Models\VerificationDecision;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;
use LogicException;
use Tests\TestCase;

class VerificationDecisionHistoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_decision_is_linked_to_exact_vacancy_and_updates_status(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $employer = User::factory()->employer()->create();

        $targetVacancy = $this->createVacancy($employer, 'Backend Engineer', JobVacancy::STATUS_PENDING_VERIFICATION);
        $otherVacancy = $this->createVacancy($employer, 'Frontend Engineer', JobVacancy::STATUS_PENDING_VERIFICATION);

        $this->actingAs($admin)
            ->post(route('admin.vacancies.decisions.store', $targetVacancy->id), [
                'decision' => VerificationDecision::DECISION_APPROVED,
                'note' => 'Dokumen dan deskripsi lowongan sudah lengkap.',
            ])
            ->assertRedirect(route('admin.vacancies.show', $targetVacancy->id));

        $this->assertDatabaseHas('verification_decisions', [
            'job_vacancy_id' => $targetVacancy->id,
            'admin_id' => $admin->id,
            'decision' => VerificationDecision::DECISION_APPROVED,
            'note' => 'Dokumen dan deskripsi lowongan sudah lengkap.',
        ]);

        $this->assertSame(JobVacancy::STATUS_APPROVED, $targetVacancy->fresh()->status);
        $this->assertSame(JobVacancy::STATUS_PENDING_VERIFICATION, $otherVacancy->fresh()->status);
        $this->assertCount(1, $targetVacancy->verificationDecisions);
        $this->assertCount(0, $otherVacancy->verificationDecisions);
    }

    public function test_decision_timestamp_and_note_are_stored_without_unnecessary_columns(): void
    {
        $this->assertSame(
            ['id', 'job_vacancy_id', 'admin_id', 'decision', 'note', 'decided_at'],
            Schema::getColumnListing('verification_decisions')
        );

        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $employer = User::factory()->employer()->create();
        $vacancy = $this->createVacancy($employer, 'Product Manager', JobVacancy::STATUS_PENDING_VERIFICATION);

        Carbon::setTestNow(Carbon::parse('2026-12-10 14:30:00', 'Asia/Jakarta'));

        try {
            // Rejected & needs_revision require a non-empty note
            $this->actingAs($admin)
                ->post(route('admin.vacancies.decisions.store', $vacancy->id), [
                    'decision' => VerificationDecision::DECISION_REJECTED,
                    'note' => '   ',
                ])
                ->assertSessionHasErrors('note');

            $this->assertDatabaseCount('verification_decisions', 0);

            // Valid needs_revision decision stores exact timestamp and trimmed note
            $this->actingAs($admin)
                ->postJson(route('admin.vacancies.decisions.store', $vacancy->id), [
                    'decision' => VerificationDecision::DECISION_NEEDS_REVISION,
                    'note' => '  Lengkapi kualifikasi minimal pengalaman kerja.  ',
                ])
                ->assertCreated()
                ->assertJsonPath('data.job_vacancy_id', $vacancy->id)
                ->assertJsonPath('data.decision', VerificationDecision::DECISION_NEEDS_REVISION)
                ->assertJsonPath('data.decision_label', 'Perlu perbaikan')
                ->assertJsonPath('data.note', 'Lengkapi kualifikasi minimal pengalaman kerja.');

            $saved = VerificationDecision::query()->firstOrFail();
            $this->assertTrue($saved->decided_at->equalTo(Carbon::parse('2026-12-10 14:30:00', 'Asia/Jakarta')));
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_history_cannot_be_modified_or_deleted_by_employer_or_model_mutation(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $employer = User::factory()->employer()->create();
        $vacancy = $this->createVacancy($employer, 'QA Engineer', JobVacancy::STATUS_PENDING_VERIFICATION);

        $decision = VerificationDecision::create([
            'job_vacancy_id' => $vacancy->id,
            'admin_id' => $admin->id,
            'decision' => VerificationDecision::DECISION_REJECTED,
            'note' => 'Posisi tidak memenuhi standar.',
            'decided_at' => now(),
        ]);

        // Employer cannot record or overwrite decisions via admin endpoint
        $this->actingAs($employer)
            ->post(route('admin.vacancies.decisions.store', $vacancy->id), [
                'decision' => VerificationDecision::DECISION_APPROVED,
                'note' => 'Diubah sepihak',
            ])
            ->assertForbidden();

        // Employer cannot mutate history via PUT/PATCH/DELETE
        $this->actingAs($employer)
            ->patchJson(route('kelola-lowongan.history', $vacancy->id), ['note' => 'Diubah'])
            ->assertStatus(405);

        $this->actingAs($employer)
            ->deleteJson(route('kelola-lowongan.history', $vacancy->id))
            ->assertStatus(405);

        // Model-level immutability guard
        try {
            $decision->update(['note' => 'Catatan diubah']);
            $this->fail('Expected LogicException when updating VerificationDecision.');
        } catch (LogicException) {
            // Expected
        }

        try {
            $decision->delete();
            $this->fail('Expected LogicException when deleting VerificationDecision.');
        } catch (LogicException) {
            // Expected
        }

        $this->assertDatabaseHas('verification_decisions', [
            'id' => $decision->id,
            'decision' => VerificationDecision::DECISION_REJECTED,
            'note' => 'Posisi tidak memenuhi standar.',
        ]);
    }

    public function test_read_access_is_restricted_by_role_and_ownership(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $owner = User::factory()->employer()->create();
        $otherEmployer = User::factory()->employer()->create();
        $jobSeeker = User::factory()->jobSeeker()->create();

        $vacancy = $this->createVacancy($owner, 'DevOps Engineer', JobVacancy::STATUS_APPROVED);

        VerificationDecision::create([
            'job_vacancy_id' => $vacancy->id,
            'admin_id' => $admin->id,
            'decision' => VerificationDecision::DECISION_APPROVED,
            'note' => 'Disetujui untuk tayang.',
            'decided_at' => now(),
        ]);

        // Guest
        $this->get(route('admin.vacancies.show', $vacancy->id))->assertRedirect(route('login'));
        $this->getJson(route('admin.vacancies.history', $vacancy->id))->assertUnauthorized();
        $this->getJson(route('kelola-lowongan.history', $vacancy->id))->assertUnauthorized();

        // Job seeker cannot access admin or employer history
        $this->actingAs($jobSeeker);
        $this->get(route('admin.vacancies.show', $vacancy->id))->assertForbidden();
        $this->getJson(route('admin.vacancies.history', $vacancy->id))->assertForbidden();
        $this->getJson(route('kelola-lowongan.history', $vacancy->id))->assertForbidden();

        // Other employer cannot access owner's vacancy detail or history, nor admin routes
        $this->actingAs($otherEmployer);
        $this->get(route('admin.vacancies.show', $vacancy->id))->assertForbidden();
        $this->get(route('kelola-lowongan.show', $vacancy->id))->assertNotFound();
        $this->getJson(route('kelola-lowongan.history', $vacancy->id))->assertNotFound();

        // Owning employer can read their own vacancy detail and history, but not admin routes
        $this->actingAs($owner);
        $this->get(route('admin.vacancies.show', $vacancy->id))->assertForbidden();
        $this->get(route('kelola-lowongan.show', $vacancy->id))
            ->assertOk()
            ->assertSeeText('Riwayat keputusan verifikasi')
            ->assertSeeText('Disetujui untuk tayang.');
        $this->getJson(route('kelola-lowongan.history', $vacancy->id))
            ->assertOk()
            ->assertJsonCount(1, 'decisions')
            ->assertJsonPath('decisions.0.note', 'Disetujui untuk tayang.');

        // Admin can read admin detail & history, but not employer-only route
        $this->actingAs($admin);
        $this->get(route('kelola-lowongan.history', $vacancy->id))->assertForbidden();
        $this->get(route('admin.vacancies.show', $vacancy->id))
            ->assertOk()
            ->assertSeeText('Riwayat keputusan verifikasi')
            ->assertSeeText('Disetujui untuk tayang.');
        $this->getJson(route('admin.vacancies.history', $vacancy->id))
            ->assertOk()
            ->assertJsonCount(1, 'decisions');
    }

    public function test_history_is_displayed_consistently_in_order_across_admin_employer_and_json(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $employer = User::factory()->employer()->create();
        $vacancy = $this->createVacancy($employer, 'Data Analyst', JobVacancy::STATUS_APPROVED);

        VerificationDecision::create([
            'job_vacancy_id' => $vacancy->id,
            'admin_id' => $admin->id,
            'decision' => VerificationDecision::DECISION_NEEDS_REVISION,
            'note' => 'Catatan tahap pertama: tambahkan kisaran lokasi.',
            'decided_at' => now()->subDays(2),
        ]);

        VerificationDecision::create([
            'job_vacancy_id' => $vacancy->id,
            'admin_id' => $admin->id,
            'decision' => VerificationDecision::DECISION_APPROVED,
            'note' => 'Catatan tahap kedua: revisi sudah sesuai.',
            'decided_at' => now()->subHour(),
        ]);

        // Admin view & JSON
        $this->actingAs($admin)
            ->get(route('admin.vacancies.show', $vacancy->id))
            ->assertOk()
            ->assertSeeText('2 catatan')
            ->assertSeeInOrder([
                'Catatan tahap kedua: revisi sudah sesuai.',
                'Catatan tahap pertama: tambahkan kisaran lokasi.',
            ]);

        $adminJson = $this->actingAs($admin)
            ->getJson(route('admin.vacancies.history', $vacancy->id))
            ->assertOk()
            ->json('decisions');

        // Employer view & JSON
        $this->actingAs($employer)
            ->get(route('kelola-lowongan.show', $vacancy->id))
            ->assertOk()
            ->assertSeeText('2 catatan')
            ->assertSeeInOrder([
                'Catatan tahap kedua: revisi sudah sesuai.',
                'Catatan tahap pertama: tambahkan kisaran lokasi.',
            ]);

        $employerJson = $this->actingAs($employer)
            ->getJson(route('kelola-lowongan.history', $vacancy->id))
            ->assertOk()
            ->json('decisions');

        $this->assertSame($adminJson, $employerJson);
        $this->assertSame(['approved', 'needs_revision'], array_column($employerJson, 'decision'));
    }

    private function createVacancy(User $employer, string $position, string $status): JobVacancy
    {
        $vacancy = new JobVacancy([
            'position' => $position,
            'description' => 'Deskripsi pekerjaan untuk posisi '.$position,
            'location' => 'Bandung',
        ]);
        $vacancy->employer_id = $employer->id;
        $vacancy->status = $status;
        $vacancy->save();

        return $vacancy;
    }
}
