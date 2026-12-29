<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class JobVacancyDraftTest extends TestCase
{
    use RefreshDatabase;

    private function completeDraft(): array
    {
        return ['position' => 'Analis', 'location' => 'Bandung', 'description' => 'Mengelola data',
            'employment_type' => 'Penuh waktu', 'work_arrangement' => 'Hybrid',
            'required_skills' => 'Excel', 'languages' => 'Bahasa Indonesia', 'language_levels' => ['Penutur asli atau bilingual'],
            'experience_requirements' => [['field' => 'Administrasi', 'months' => 0]],
            'education_level' => 'S1', 'education_field' => 'Administrasi'];
    }

    public function test_structured_requirements_survive_reopening_and_existing_drafts_remain_editable(): void
    {
        $owner = User::factory()->create(['role' => User::ROLE_EMPLOYER]);
        $this->actingAs($owner)->post(route('employer.drafts.store'), array_replace($this->completeDraft(), [
            'position' => 'Staf Administrasi', 'required_skills' => 'Microsoft Excel, Pengarsipan',
            'preferred_skills' => 'Canva', 'languages' => 'Bahasa Inggris, Bahasa Indonesia', 'experience_field' => 'Administrasi', 'experience_months' => 12,
            'language_levels' => ['Mahir', 'Penutur asli atau bilingual'],
            'experience_requirements' => [['field' => 'Administrasi', 'months' => 12], ['field' => 'Pelayanan', 'months' => 6]],
            'education_level' => 'S1', 'education_field' => 'Administrasi Bisnis',
            'employment_type' => 'Penuh waktu', 'work_arrangement' => 'Hybrid',
        ]))->assertRedirect();
        $draft = \App\Models\JobVacancy::where('employer_id', $owner->id)->firstOrFail();
        $this->assertSame(['Microsoft Excel', 'Pengarsipan'], $draft->required_skills);
        $this->assertSame(['Bahasa Inggris', 'Bahasa Indonesia'], $draft->languages);
        $this->assertSame('Administrasi', $draft->experience_requirements[0]['field']);
        $this->assertEquals(6, $draft->experience_requirements[1]['months']);
        $this->get(route('employer.drafts.edit', $draft->id))->assertOk()->assertSee('Microsoft Excel, Pengarsipan')->assertSee('Administrasi Bisnis');
        $this->patch(route('employer.drafts.update', $draft->id), array_replace($this->completeDraft(), ['position' => 'Staf Senior', 'required_skills' => 'Microsoft Excel, Pengarsipan', 'languages' => 'Bahasa Inggris, Bahasa Indonesia', 'language_levels' => ['Mahir', 'Penutur asli atau bilingual']]))->assertRedirect();
        $this->assertSame(['Microsoft Excel', 'Pengarsipan'], $draft->fresh()->required_skills);
        $this->assertSame(['Bahasa Inggris', 'Bahasa Indonesia'], $draft->fresh()->languages);
        $this->post(route('employer.drafts.store'), array_replace($this->completeDraft(), ['experience_requirements' => [['field' => 'Administrasi', 'months' => -1]]]))->assertSessionHasErrors('experience_requirements.0.months');
        $this->post(route('employer.drafts.store'), [])->assertSessionHasErrors('position');
    }

    public function test_employer_can_use_the_draft_pages_and_other_employers_cannot_access_them(): void
    {
        $owner = User::factory()->create(['role' => User::ROLE_EMPLOYER]);
        $this->actingAs($owner)->get(route('dashboard.employer'))->assertOk()
            ->assertSee('Kelola Draft')->assertSee(route('employer.drafts.index'), false);
        $this->get(route('employer.drafts.create'))->assertOk()->assertSee('Simpan draft');
        $response = $this->post(route('employer.drafts.store'), $this->completeDraft());
        $draft = \App\Models\JobVacancy::where('employer_id', $owner->id)->firstOrFail();
        $response->assertRedirect(route('employer.drafts.edit', $draft->id));
        $this->get(route('employer.drafts.index'))->assertOk()->assertSee('Analis');
        $this->get(route('employer.drafts.edit', $draft->id))->assertOk()->assertSee('Bandung');
        $this->patch(route('employer.drafts.update', $draft->id), array_replace($this->completeDraft(), ['position' => 'Analis Senior']))->assertRedirect();
        $this->assertDatabaseHas('job_vacancies', ['id' => $draft->id, 'position' => 'Analis Senior', 'status' => 'draft']);
        $this->get(route('employer.drafts.index'))->assertOk()->assertSee('Analis Senior');
        $this->get(route('employer.drafts.edit', $draft->id))->assertOk()->assertSee('value="Analis Senior"', false)->assertSee('Draft');
        $other = User::factory()->create(['role' => User::ROLE_EMPLOYER]);
        $this->actingAs($other)->get(route('employer.drafts.edit', $draft->id))->assertNotFound();
        $this->patch(route('employer.drafts.update', $draft->id), ['position' => 'Diubah'])->assertNotFound();
        $this->actingAs(User::factory()->jobSeeker()->create())->get(route('employer.drafts.index'))->assertForbidden();
        $this->assertDatabaseHas('job_vacancies', ['id' => $draft->id, 'position' => 'Analis Senior']);
    }

    public function test_only_the_owner_can_delete_a_draft_and_non_draft_statuses_are_guarded(): void
    {
        $owner = User::factory()->create(['role' => User::ROLE_EMPLOYER]);
        $draft = new \App\Models\JobVacancy(array_replace($this->completeDraft(), ['position' => 'Draft yang dapat dihapus']));
        $draft->employer_id = $owner->id;
        $draft->status = \App\Models\JobVacancy::STATUS_DRAFT;
        $draft->save();

        $this->actingAs($owner)->get(route('employer.drafts.index'))
            ->assertOk()->assertSee('Edit draft')->assertSee('Hapus')
            ->assertSee('data-confirm-title="Hapus draft lowongan?"', false)->assertSee('name="_token"', false)
            ->assertSee('name="_method" value="DELETE"', false);

        $other = User::factory()->create(['role' => User::ROLE_EMPLOYER]);
        $this->actingAs($other)->delete(route('employer.drafts.destroy', $draft->id))->assertNotFound();
        $this->assertDatabaseHas('job_vacancies', ['id' => $draft->id, 'status' => 'draft']);

        $this->actingAs($owner)->delete(route('employer.drafts.destroy', $draft->id))
            ->assertRedirect(route('employer.drafts.index'))->assertSessionHas('success');
        $this->assertDatabaseMissing('job_vacancies', ['id' => $draft->id]);

        foreach ([
            \App\Models\JobVacancy::STATUS_PENDING_VERIFICATION,
            \App\Models\JobVacancy::STATUS_APPROVED,
            \App\Models\JobVacancy::STATUS_REJECTED,
            \App\Models\JobVacancy::STATUS_NEEDS_REVISION,
        ] as $status) {
            $vacancy = new \App\Models\JobVacancy(['position' => 'Lowongan '.$status]);
            $vacancy->employer_id = $owner->id;
            $vacancy->status = $status;
            $vacancy->save();

            $this->delete(route('employer.drafts.destroy', $vacancy->id))->assertNotFound();
            $this->assertDatabaseHas('job_vacancies', ['id' => $vacancy->id, 'status' => $status]);
            if ($status !== \App\Models\JobVacancy::STATUS_NEEDS_REVISION) {
                $this->patch(route('employer.drafts.update', $vacancy->id), $this->completeDraft())->assertNotFound();
            }
        }

        $protectedDraft = new \App\Models\JobVacancy($this->completeDraft());
        $protectedDraft->employer_id = $owner->id;
        $protectedDraft->status = \App\Models\JobVacancy::STATUS_DRAFT;
        $protectedDraft->save();

        auth()->logout();
        $this->delete(route('employer.drafts.destroy', $protectedDraft->id))->assertRedirect(route('login'));
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $this->actingAs($admin)->delete(route('employer.drafts.destroy', $protectedDraft->id))->assertForbidden();
        $this->assertDatabaseHas('job_vacancies', ['id' => $protectedDraft->id, 'status' => 'draft']);
    }

    public function test_invalid_draft_edit_preserves_saved_data_and_only_owner_can_edit(): void
    {
        $owner = User::factory()->create(['role' => User::ROLE_EMPLOYER]);
        $this->actingAs($owner)->post(route('employer.drafts.store'), $this->completeDraft())->assertRedirect();
        $draft = \App\Models\JobVacancy::where('employer_id', $owner->id)->firstOrFail();

        $this->get(route('employer.drafts.edit', $draft->id))->assertOk()->assertSee('value="Analis"', false);
        $this->patch(route('employer.drafts.update', $draft->id), [])->assertSessionHasErrors('position');
        $this->assertDatabaseHas('job_vacancies', ['id' => $draft->id, 'position' => 'Analis', 'status' => 'draft']);

        $other = User::factory()->create(['role' => User::ROLE_EMPLOYER]);
        $this->actingAs($other)->get(route('employer.drafts.edit', $draft->id))->assertNotFound();
        $this->patch(route('employer.drafts.update', $draft->id), array_replace($this->completeDraft(), ['position' => 'Diubah']))->assertNotFound();
        $this->assertDatabaseHas('job_vacancies', ['id' => $draft->id, 'position' => 'Analis', 'status' => 'draft']);
    }

    public function test_employer_can_save_and_reopen_an_incomplete_draft(): void
    {
        $owner = User::factory()->create(['role' => User::ROLE_EMPLOYER]);
        $this->actingAs($owner);

        $created = $this->postJson(route('vacancy.drafts.store'), [
            'position' => 'Analis',
            'location' => 'Bandung',
        ])->assertCreated()->assertJsonPath('status', 'draft');
        $id = $created->json('id');

        $this->patchJson(route('vacancy.drafts.update', $id), ['description' => 'Mengelola data'])
            ->assertOk()->assertJsonPath('position', 'Analis')
            ->assertJsonPath('description', 'Mengelola data');
        $this->getJson(route('vacancy.drafts.show', $id))
            ->assertOk()->assertJsonPath('location', 'Bandung');
        $this->getJson(route('vacancy.drafts.index'))->assertJsonCount(1);
        $this->patchJson(route('vacancy.drafts.update', $id), ['status' => 'approved'])
            ->assertUnprocessable();
        $this->assertDatabaseHas('job_vacancies', ['id' => $id, 'status' => 'draft', 'employer_id' => $owner->id]);

        $other = User::factory()->create(['role' => User::ROLE_EMPLOYER]);
        $this->actingAs($other)->getJson(route('vacancy.drafts.show', $id))->assertNotFound();
        $this->patchJson(route('vacancy.drafts.update', $id), ['position' => 'Lain'])->assertNotFound();
        $this->getJson(route('vacancy.drafts.index'))->assertJsonCount(0);
        $this->actingAs(User::factory()->jobSeeker()->create())
            ->getJson(route('vacancy.drafts.show', $id))->assertForbidden();
        $this->postJson(route('vacancy.drafts.store'), ['position' => 'Lain'])->assertForbidden();
        $this->assertDatabaseHas('job_vacancies', ['id' => $id, 'position' => 'Analis']);
        auth()->logout();
        $this->getJson(route('vacancy.drafts.show', $id))->assertUnauthorized();
    }
}
