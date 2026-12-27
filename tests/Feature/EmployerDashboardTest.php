<?php

namespace Tests\Feature;

use App\Models\JobApplication;
use App\Models\JobVacancy;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmployerDashboardTest extends TestCase
{
    use RefreshDatabase;

    private function vacancy(User $owner, string $title, string $status): JobVacancy
    {
        return JobVacancy::forceCreate([
            'employer_id' => $owner->id,
            'position' => $title,
            'location' => 'Bandung',
            'work_arrangement' => 'Hybrid',
            'status' => $status,
        ]);
    }

    public function test_dashboard_scopes_each_section_and_counts_only_applications_for_published_jobs(): void
    {
        $owner = User::factory()->employer()->create();
        $other = User::factory()->employer()->create();
        $draft = $this->vacancy($owner, 'Data Analyst', JobVacancy::STATUS_DRAFT);
        $this->vacancy($owner, 'Belum terbit', JobVacancy::STATUS_APPROVED);
        $pending = $this->vacancy($owner, 'Marketing', JobVacancy::STATUS_PENDING_VERIFICATION);
        $job = $this->vacancy($owner, 'Designer', JobVacancy::STATUS_APPROVED);
        $publication = ['verification_decision' => JobVacancy::DECISION_APPROVED, 'verified_at' => now(), 'published_at' => now()];
        $job->forceFill($publication)->save();
        $this->vacancy($other, 'Posisi lain', JobVacancy::STATUS_APPROVED)->forceFill($publication)->save();
        $this->vacancy($other, 'Draft lain', JobVacancy::STATUS_DRAFT);
        JobApplication::submitFor(User::factory()->jobSeeker()->create(), [
            'job_vacancy_id' => $job->id,
            'cover_letter' => 'Saya tertarik dengan posisi ini.',
        ]);

        $response = $this->actingAs($owner)->get(route('dashboard.employer', ['employer_id' => $other->id]))
            ->assertOk()->assertDontSee('Posisi lain')->assertDontSee('Draft lain');

        $this->assertSame([$job->id], $response->viewData('active')->modelKeys());
        $this->assertSame(1, $response->viewData('active')->first()->applications_count);
        $this->assertSame([$draft->id], $response->viewData('drafts')->modelKeys());
        $this->assertSame([$pending->id], $response->viewData('submissions')->modelKeys());
        $response->assertSee('1 pelamar')
            ->assertSee(route('employer.vacancies.applications', $job->id), false)
            ->assertSee(route('employer.drafts.edit', $draft->id), false)
            ->assertSee(route('kelola-lowongan.show', $pending->id), false)
            ->assertSee('Menunggu verifikasi');
    }

    public function test_empty_dashboard_preserves_profile_and_draft_entry_points(): void
    {
        $owner = User::factory()->employer()->create(['name' => 'Farhan Chanafi']);
        $this->actingAs($owner)->get(route('dashboard.employer'))->assertOk()
            ->assertSee('Farhan Chanafi')->assertSee('FC')
            ->assertSee('Belum ada lowongan yang terbit.')
            ->assertSee('Belum ada draft yang tersimpan.')
            ->assertSee(route('employer.profile.edit'), false)
            ->assertSee(route('employer.drafts.create'), false)
            ->assertSee(route('employer.drafts.index'), false)
            ->assertSee(route('kelola-lowongan.index'), false);

        $this->get(route('employer.drafts.create'))->assertOk()->assertSee('Simpan draft');
        $this->assertDatabaseCount('job_vacancies', 0);
    }

    public function test_dashboard_shows_feedback_and_limits_recent_drafts(): void
    {
        $owner = User::factory()->employer()->create();
        $this->vacancy($owner, 'Draft lama', JobVacancy::STATUS_DRAFT);
        $this->vacancy($owner, '', JobVacancy::STATUS_DRAFT);
        $this->vacancy($owner, 'Draft terbaru', JobVacancy::STATUS_DRAFT);
        $revision = $this->vacancy($owner, 'Perbaikan', JobVacancy::STATUS_NEEDS_REVISION);
        $rejected = $this->vacancy($owner, 'Ditolak', JobVacancy::STATUS_REJECTED);

        $this->actingAs($owner)->get(route('dashboard.employer'))->assertOk()
            ->assertSeeInOrder(['Draft terbaru', 'Lowongan tanpa judul'])->assertDontSee('Draft lama')
            ->assertSee(route('kelola-lowongan.show', $revision->id), false)
            ->assertSee(route('kelola-lowongan.show', $rejected->id), false);
    }
}
