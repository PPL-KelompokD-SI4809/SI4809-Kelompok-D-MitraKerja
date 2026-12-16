<?php

namespace Tests\Feature;

use App\Models\JobVacancy;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class JobVacancySubmissionTest extends TestCase
{
    use RefreshDatabase;

    public function test_submitting_a_complete_draft_promotes_the_same_record_and_adds_it_to_the_admin_queue(): void
    {
        $employer = User::factory()->employer()->create();
        $this->actingAs($employer)->post(route('employer.drafts.store'), $this->completeData())->assertRedirect();
        $draft = JobVacancy::where('employer_id', $employer->id)->sole();
        $detail = route('kelola-lowongan.show', $draft->id);

        $this->get(route('employer.drafts.edit', $draft->id))
            ->assertOk()
            ->assertSee($detail)
            ->assertSeeText('Tinjau lowongan');
        $this->get($detail)
            ->assertOk()
            ->assertSee(route('kelola-lowongan.submit', $draft->id))
            ->assertSeeText('Ajukan untuk verifikasi');

        $this->post(route('kelola-lowongan.submit', $draft->id), [
            'position' => 'Perubahan yang belum disimpan',
            'status' => 'approved',
        ])->assertRedirect($detail)
            ->assertSessionHas('vacancy_submission_status', 'Lowongan berhasil diajukan untuk verifikasi.');

        $this->assertDatabaseCount('job_vacancies', 1);
        $this->assertDatabaseHas('job_vacancies', [
            'id' => $draft->id,
            'employer_id' => $employer->id,
            'position' => 'Analis Operasional SKM-54',
            'work_arrangement' => 'Shift',
            'status' => JobVacancy::STATUS_PENDING_VERIFICATION,
        ]);
        $this->get($detail)->assertOk()
            ->assertSeeText('Menunggu verifikasi')
            ->assertSeeText('Lowongan berhasil diajukan untuk verifikasi.')
            ->assertDontSeeText('Ajukan untuk verifikasi');
        $this->get(route('kelola-lowongan.index'))->assertOk()->assertSeeText('Menunggu verifikasi');
        $this->getJson(route('vacancy.drafts.index'))->assertJsonCount(0);
        $this->patchJson(route('vacancy.drafts.update', $draft->id), ['location' => 'Jakarta'])->assertNotFound();

        $this->actingAs(User::factory()->create(['role' => User::ROLE_ADMIN]))
            ->get(route('admin.vacancies.queue'))->assertOk()->assertSeeText('Analis Operasional SKM-54');

        auth()->logout();
        $this->get(route('home'))->assertOk()->assertDontSeeText('Analis Operasional SKM-54');
    }

    public function test_incomplete_saved_draft_redirects_to_edit_with_field_errors(): void
    {
        $employer = User::factory()->employer()->create();
        $this->actingAs($employer);
        $id = $this->postJson(route('vacancy.drafts.store'), ['description' => 'Mengelola laporan.'])
            ->assertCreated()->json('id');

        $this->post(route('kelola-lowongan.submit', $id), $this->completeData())
            ->assertRedirect(route('employer.drafts.edit', $id))
            ->assertSessionHasErrors([
                'position' => 'Kolom posisi pekerjaan wajib diisi.',
                'location',
                'employment_type',
                'work_arrangement',
                'required_skills',
                'language_levels',
                'experience_requirements.0.field',
            ]);

        $this->assertDatabaseHas('job_vacancies', ['id' => $id, 'status' => 'draft', 'position' => null]);
        $this->get(route('employer.drafts.edit', $id))->assertOk()->assertSeeText('Kolom posisi pekerjaan wajib diisi.');
    }

    public function test_submit_requires_the_draft_owner_and_the_employer_role(): void
    {
        $employer = User::factory()->employer()->create();
        $draft = $this->draftFor($employer);
        $submit = route('kelola-lowongan.submit', $draft->id);

        $this->post($submit)->assertRedirect(route('login'));
        $this->actingAs(User::factory()->jobSeeker()->create())->post($submit)->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => User::ROLE_ADMIN]))->post($submit)->assertForbidden();
        $this->actingAs(User::factory()->employer()->create())->post($submit)->assertNotFound();
        $this->actingAs($employer)->post(route('kelola-lowongan.submit', $draft->id + 1))->assertNotFound();

        $this->assertSame('draft', $draft->fresh()->status);
    }

    public function test_repeated_submission_is_a_no_op_and_decided_vacancies_cannot_be_submitted(): void
    {
        $employer = User::factory()->employer()->create();
        $draft = $this->draftFor($employer);
        $submit = route('kelola-lowongan.submit', $draft->id);
        $detail = route('kelola-lowongan.show', $draft->id);

        $this->actingAs($employer)->post($submit)->assertRedirect($detail);
        $snapshot = $draft->fresh()->getRawOriginal();
        $this->travel(1)->minute();
        $this->post($submit)->assertRedirect($detail)
            ->assertSessionHas('vacancy_submission_status', 'Lowongan sudah diajukan dan sedang menunggu verifikasi.');
        $this->travelBack();

        $this->assertDatabaseCount('job_vacancies', 1);
        $this->assertSame($snapshot, $draft->fresh()->getRawOriginal());

        $draft->forceFill(['status' => 'approved'])->save();
        $this->post($submit)->assertStatus(409);
        $this->assertSame('approved', $draft->fresh()->status);
    }

    public function test_complete_legacy_experience_can_be_submitted_without_changing_saved_job_details(): void
    {
        $employer = User::factory()->employer()->create();
        $draft = $this->draftFor($employer, [
            'experience_requirements' => null,
            'experience_field' => 'Operasional',
            'experience_months' => 0,
        ]);

        $this->actingAs($employer)->post(route('kelola-lowongan.submit', $draft->id))
            ->assertRedirect(route('kelola-lowongan.show', $draft->id));

        $this->assertSame(JobVacancy::STATUS_PENDING_VERIFICATION, $draft->fresh()->status);
        $this->assertNull($draft->fresh()->experience_requirements);
    }

    public function test_saved_choices_and_structured_requirements_are_revalidated_on_submission(): void
    {
        $employer = User::factory()->employer()->create();
        $draft = $this->draftFor($employer, [
            'work_arrangement' => 'Tipe lama tidak dikenal',
            'languages' => ['Bahasa Indonesia', 'Bahasa Inggris'],
            'experience_requirements' => [['field' => 'Operasional', 'months' => -1]],
        ]);

        $this->actingAs($employer)->postJson(route('kelola-lowongan.submit', $draft->id))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['work_arrangement', 'language_levels', 'experience_requirements.0.months']);

        $this->assertSame('draft', $draft->fresh()->status);
    }

    public function test_submitted_vacancy_can_be_revised_approved_and_published_through_the_current_workflow(): void
    {
        $employer = User::factory()->employer()->create();
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $this->actingAs($employer)->post(route('employer.drafts.store'), $this->completeData())->assertRedirect();
        $draft = JobVacancy::where('employer_id', $employer->id)->sole();
        $detail = route('kelola-lowongan.show', $draft->id);
        $submit = route('kelola-lowongan.submit', $draft->id);
        $publicSearch = route('vacancies.search', ['q' => 'SKM-54']);
        $title = $draft->position;

        $this->post($submit)->assertRedirect($detail);
        $this->delete(route('employer.drafts.destroy', $draft->id))->assertNotFound();
        $this->get($publicSearch)->assertOk()->assertDontSeeText($title);

        $note = 'Mohon lengkapi deskripsi pekerjaan dengan tanggung jawab harian.';
        $this->actingAs($admin)->get(route('admin.vacancies.queue'))->assertOk()->assertSeeText($title);
        $this->get(route('admin.vacancies.show', $draft->id))->assertOk()
            ->assertSeeText('Microsoft Excel')
            ->assertSeeText('Manajemen');
        $this->patch(route('admin.vacancies.decide', $draft->id), [
            'decision' => JobVacancy::STATUS_NEEDS_REVISION,
            'decision_note' => $note,
        ])->assertRedirect(route('admin.vacancies.queue'));

        $this->actingAs($employer)->get($detail)->assertOk()
            ->assertSeeText('Perbaiki pengajuan')
            ->assertSeeText($note);
        $this->post($submit)->assertStatus(409);
        $this->patch(route('employer.drafts.update', $draft->id), array_replace($this->completeData(), [
            'description' => 'Menyiapkan laporan harian dan memeriksa persediaan.',
            'submit_action' => 'resubmit',
        ]))->assertRedirect($detail);
        $this->assertDatabaseHas('job_vacancies', [
            'id' => $draft->id,
            'status' => JobVacancy::STATUS_PENDING_VERIFICATION,
            'description' => 'Menyiapkan laporan harian dan memeriksa persediaan.',
            'decision_note' => null,
        ]);

        $this->actingAs($admin)->post(route('admin.vacancies.approve', $draft->id))
            ->assertRedirect(route('admin.vacancies.queue'));
        $this->actingAs($employer)->get($detail)->assertOk()
            ->assertSeeText('Disetujui')
            ->assertSeeText($note);
        $this->get($publicSearch)->assertOk()->assertSeeText($title);
        $this->assertSame(JobVacancy::STATUS_APPROVED, $draft->fresh()->status);
        $this->assertDatabaseCount('job_vacancies', 1);
    }

    private function completeData(): array
    {
        return [
            'position' => 'Analis Operasional SKM-54',
            'description' => 'Mengelola laporan operasional perusahaan.',
            'location' => 'Bandung',
            'employment_type' => 'Penuh waktu',
            'work_arrangement' => 'Shift',
            'required_skills' => ['Microsoft Excel'],
            'languages' => ['Bahasa Indonesia'],
            'language_levels' => ['Mahir'],
            'experience_requirements' => [['field' => 'Operasional', 'months' => 0]],
            'education_level' => 'Diploma',
            'education_field' => 'Manajemen',
        ];
    }

    private function draftFor(User $employer, array $overrides = []): JobVacancy
    {
        $draft = new JobVacancy(array_replace($this->completeData(), $overrides));
        $draft->employer_id = $employer->id;
        $draft->status = 'draft';
        $draft->save();

        return $draft;
    }
}
