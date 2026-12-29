<?php

namespace Tests\Feature;

use App\Models\JobVacancy;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class AdminVacancyApprovalTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_authorized_admin_can_approve_vacancy(): void
    {
        $employer = User::factory()->employer()->create();
        $jobSeeker = User::factory()->jobSeeker()->create();
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $vacancy = $this->createVacancy($employer, 'Backend Engineer', 'Jakarta');
        $approveUrl = route('admin.vacancies.approve', $vacancy->id);

        $this->post($approveUrl)->assertRedirect(route('login'));
        $this->postJson($approveUrl)->assertUnauthorized();

        $this->actingAs($employer)->post($approveUrl)->assertForbidden();
        $this->actingAs($employer)->postJson($approveUrl)->assertForbidden();

        $this->actingAs($jobSeeker)->post($approveUrl)->assertForbidden();
        $this->actingAs($jobSeeker)->postJson($approveUrl)->assertForbidden();

        $vacancy->refresh();
        $this->assertSame(JobVacancy::STATUS_PENDING_VERIFICATION, $vacancy->status);
        $this->assertNull($vacancy->verified_by);
        $this->assertNull($vacancy->verification_decision);
        $this->assertNull($vacancy->verified_at);
        $this->assertNull($vacancy->published_at);

        $this->expectException(AuthorizationException::class);
        $vacancy->approveBy($employer);

        // Authorized admin succeeds (tested below in dedicated test)
        $this->assertTrue($admin->isAdmin());
    }

    public function test_admin_approval_records_decision_timestamp_and_links_to_correct_submission(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-10 10:30:00'));

        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $employer = User::factory()->employer()->create();

        $targetVacancy = $this->createVacancy($employer, 'Product Designer', 'Bandung');
        $otherVacancy = $this->createVacancy($employer, 'QA Engineer', 'Surabaya');

        $this->actingAs($admin)
            ->get(route('admin.vacancies.queue'))
            ->assertOk()
            ->assertSee(route('admin.vacancies.approve', $targetVacancy->id), false)
            ->assertSee('Setujui');

        $this->actingAs($admin)
            ->postJson(route('admin.vacancies.approve', $targetVacancy->id), ['approval_note' => str_repeat('a', 2001)])
            ->assertUnprocessable()->assertJsonValidationErrors('approval_note');
        $this->assertSame(JobVacancy::STATUS_PENDING_VERIFICATION, $targetVacancy->fresh()->status);

        $note = 'Mohon perbarui informasi kontak jika ada perubahan.';
        $this->post(route('admin.vacancies.approve', $targetVacancy->id), ['approval_note' => $note])
            ->assertRedirect(route('admin.vacancies.queue'))
            ->assertSessionHas('success');

        $targetVacancy->refresh();
        $otherVacancy->refresh();

        $this->assertSame(JobVacancy::STATUS_APPROVED, $targetVacancy->status);
        $this->assertSame($admin->id, $targetVacancy->verified_by);
        $this->assertSame(JobVacancy::DECISION_APPROVED, $targetVacancy->verification_decision);
        $this->assertNotNull($targetVacancy->verified_at);
        $this->assertNotNull($targetVacancy->published_at);
        $this->assertTrue($targetVacancy->verified_at->equalTo(Carbon::parse('2026-12-10 10:30:00')));
        $this->assertTrue($targetVacancy->isPublished());
        $this->assertSame($note, $targetVacancy->verificationDecisions()->sole()->note);

        // Other pending submission must remain untouched
        $this->assertSame(JobVacancy::STATUS_PENDING_VERIFICATION, $otherVacancy->status);
        $this->assertNull($otherVacancy->verified_by);
        $this->assertNull($otherVacancy->verification_decision);
        $this->assertNull($otherVacancy->verified_at);
        $this->assertNull($otherVacancy->published_at);
        $this->assertFalse($otherVacancy->isPublished());

        // Approved vacancy leaves pending queue and shows Disetujui on employer view
        $this->actingAs($admin)
            ->get(route('admin.vacancies.queue'))
            ->assertOk()
            ->assertDontSee('Product Designer')
            ->assertSee('QA Engineer');

        $this->actingAs($employer)
            ->get(route('kelola-lowongan.show', $targetVacancy->id))
            ->assertOk()
            ->assertSeeText('Disetujui')
            ->assertSeeText($note);

        Carbon::setTestNow();
    }

    public function test_only_pending_vacancies_meeting_publication_rules_can_be_approved_and_published(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $employer = User::factory()->employer()->create();
        $jobSeeker = User::factory()->jobSeeker()->create();

        $draftVacancy = $this->createVacancy($employer, 'Draft Dev', 'Jakarta', JobVacancy::STATUS_DRAFT);
        $incompletePending = $this->createVacancy($employer, null, 'Jakarta', JobVacancy::STATUS_PENDING_VERIFICATION);
        $manuallyApprovedWithoutDecision = $this->createVacancy($employer, 'Bypassed Status', 'Jakarta', JobVacancy::STATUS_APPROVED);
        $validPending = $this->createVacancy($employer, 'Data Analyst', 'Yogyakarta', JobVacancy::STATUS_PENDING_VERIFICATION);

        $this->actingAs($admin)
            ->postJson(route('admin.vacancies.approve', $draftVacancy->id))
            ->assertStatus(422);

        $this->actingAs($admin)
            ->postJson(route('admin.vacancies.approve', $incompletePending->id))
            ->assertStatus(422);

        $this->actingAs($admin)
            ->postJson(route('admin.vacancies.approve', 999999))
            ->assertNotFound();

        // None are published yet
        $this->assertCount(0, JobVacancy::published()->get());
        $this->assertFalse($manuallyApprovedWithoutDecision->isPublished());

        $this->actingAs($admin)
            ->postJson(route('admin.vacancies.approve', $validPending->id))
            ->assertOk()
            ->assertJsonPath('vacancy.status', JobVacancy::STATUS_APPROVED)
            ->assertJsonPath('vacancy.verification_decision', JobVacancy::DECISION_APPROVED)
            ->assertJsonPath('vacancy.verified_by', $admin->id);

        // Re-approving an already approved vacancy is rejected
        $this->actingAs($admin)
            ->postJson(route('admin.vacancies.approve', $validPending->id))
            ->assertStatus(422);

        // Only the properly approved vacancy is active/published
        $publishedIds = JobVacancy::published()->pluck('id')->all();
        $this->assertSame([$validPending->id], $publishedIds);

        $this->actingAs($jobSeeker)
            ->getJson(route('lowongan.index'))
            ->assertOk()
            ->assertJsonCount(1, 'vacancies')
            ->assertJsonPath('vacancies.0.id', $validPending->id)
            ->assertJsonPath('vacancies.0.position', 'Data Analyst');
    }

    private function createVacancy(
        User $employer,
        ?string $position,
        ?string $location,
        string $status = JobVacancy::STATUS_PENDING_VERIFICATION
    ): JobVacancy {
        $vacancy = new JobVacancy([
            'position' => $position,
            'location' => $location,
            'description' => 'Deskripsi pekerjaan standar.',
        ]);
        $vacancy->employer_id = $employer->id;
        $vacancy->status = $status;
        $vacancy->save();

        return $vacancy;
    }
}
