<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class JobVacancyDraftTest extends TestCase
{
    use RefreshDatabase;

    public function test_structured_requirements_survive_reopening_and_existing_drafts_remain_editable(): void
    {
        $owner = User::factory()->create(['role' => User::ROLE_EMPLOYER]);
        $this->actingAs($owner)->post(route('employer.drafts.store'), [
            'position' => 'Staf Administrasi', 'required_skills' => 'Microsoft Excel, Pengarsipan',
            'preferred_skills' => 'Canva', 'languages' => 'Bahasa Inggris, Bahasa Indonesia', 'experience_months' => 12,
            'education_level' => 'S1', 'education_field' => 'Administrasi Bisnis',
            'employment_type' => 'Penuh waktu', 'work_arrangement' => 'Hybrid',
        ])->assertRedirect();
        $draft = \App\Models\JobVacancy::where('employer_id', $owner->id)->firstOrFail();
        $this->assertSame(['Microsoft Excel', 'Pengarsipan'], $draft->required_skills);
        $this->assertSame(['Bahasa Inggris', 'Bahasa Indonesia'], $draft->languages);
        $this->get(route('employer.drafts.edit', $draft->id))->assertOk()->assertSee('Microsoft Excel, Pengarsipan')->assertSee('Administrasi Bisnis');
        $this->patch(route('employer.drafts.update', $draft->id), ['position' => 'Staf Senior'])->assertRedirect();
        $this->assertSame(['Microsoft Excel', 'Pengarsipan'], $draft->fresh()->required_skills);
        $this->assertSame(['Bahasa Inggris', 'Bahasa Indonesia'], $draft->fresh()->languages);
        $this->post(route('employer.drafts.store'), ['experience_months' => -1])->assertSessionHasErrors('experience_months');
    }

    public function test_employer_can_use_the_draft_pages_and_other_employers_cannot_access_them(): void
    {
        $owner = User::factory()->create(['role' => User::ROLE_EMPLOYER]);
        $this->actingAs($owner)->get(route('dashboard.employer'))->assertOk()->assertSee('Kelola draft lowongan');
        $this->get(route('employer.drafts.create'))->assertOk()->assertSee('Simpan draft');
        $response = $this->post(route('employer.drafts.store'), ['position' => 'Analis', 'location' => 'Bandung']);
        $draft = \App\Models\JobVacancy::where('employer_id', $owner->id)->firstOrFail();
        $response->assertRedirect(route('employer.drafts.edit', $draft->id));
        $this->get(route('employer.drafts.index'))->assertOk()->assertSee('Analis');
        $this->get(route('employer.drafts.edit', $draft->id))->assertOk()->assertSee('Bandung');
        $this->patch(route('employer.drafts.update', $draft->id), ['position' => 'Analis Senior'])->assertRedirect();
        $this->assertDatabaseHas('job_vacancies', ['id' => $draft->id, 'position' => 'Analis Senior', 'status' => 'draft']);
        $other = User::factory()->create(['role' => User::ROLE_EMPLOYER]);
        $this->actingAs($other)->get(route('employer.drafts.edit', $draft->id))->assertNotFound();
        $this->patch(route('employer.drafts.update', $draft->id), ['position' => 'Diubah'])->assertNotFound();
        $this->actingAs(User::factory()->jobSeeker()->create())->get(route('employer.drafts.index'))->assertForbidden();
        $this->assertDatabaseHas('job_vacancies', ['id' => $draft->id, 'position' => 'Analis Senior']);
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
