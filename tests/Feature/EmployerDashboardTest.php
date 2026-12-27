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
        $this->assertSame($pending->id, $response->viewData('submissions')->firstWhere('status', JobVacancy::STATUS_PENDING_VERIFICATION)->id);
        $this->assertCount(3, $response->viewData('submissions'));
    }
}
