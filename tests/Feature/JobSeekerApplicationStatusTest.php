<?php

namespace Tests\Feature;

use App\Models\JobApplication;
use App\Models\JobVacancy;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class JobSeekerApplicationStatusTest extends TestCase
{
    use RefreshDatabase;

    private function createVacancy(string $position = 'Backend Engineer'): JobVacancy
    {
        $employer = User::factory()->create(['role' => User::ROLE_EMPLOYER]);
        $employer->companyProfile()->forceCreate([
            'company_name' => 'PT Mitra Nusantara',
            'industry' => 'Teknologi',
            'address' => 'Jakarta',
        ]);

        $vacancy = new JobVacancy([
            'position' => $position,
            'description' => 'Mengembangkan layanan web.',
            'location' => 'Jakarta Selatan',
            'employment_type' => 'Penuh Waktu',
            'work_arrangement' => 'Hybrid',
        ]);
        $vacancy->employer_id = $employer->id;
        $vacancy->status = JobVacancy::STATUS_APPROVED;
        $vacancy->save();

        return $vacancy;
    }

    public function test_job_seeker_sees_own_application_status_and_update_timestamp(): void
    {
        $jobSeeker = User::factory()->create(['role' => User::ROLE_JOB_SEEKER]);
        $vacancy = $this->createVacancy('Frontend Developer');
        $updatedAt = Carbon::create(2026, 12, 16, 14, 30, 0, config('app.timezone'));
        $vacancy->forceFill([
            'verification_decision' => JobVacancy::DECISION_APPROVED,
            'verified_at' => $updatedAt,
            'published_at' => $updatedAt,
        ])->save();

        $application = JobApplication::create([
            'job_vacancy_id' => $vacancy->id,
            'job_seeker_id' => $jobSeeker->id,
            'status' => JobApplication::STATUS_INTERVIEW,
            'status_updated_at' => $updatedAt,
            'candidate_note' => 'Jadwal wawancara akan dikirim melalui email.',
        ]);

        $this->actingAs($jobSeeker)
            ->get(route('jobseeker.applications.status.index'))
            ->assertOk()
            ->assertSee('Frontend Developer')
            ->assertSee('PT Mitra Nusantara')
            ->assertSee('Wawancara')
            ->assertSee('16 Des 2026, 21:30 WIB');

        $this->actingAs($jobSeeker)
            ->get(route('jobseeker.applications.status.show', $application->id))
            ->assertOk()
            ->assertSee('Frontend Developer')
            ->assertSee('Wawancara')
            ->assertSee('16 Des 2026, 21:30 WIB')
            ->assertSee('Jadwal wawancara akan dikirim melalui email.')
            ->assertSee(route('vacancies.show', $vacancy));

        $this->actingAs($jobSeeker)
            ->get(route('dashboard.job_seeker'))
            ->assertOk()
            ->assertSee('Status Lamaran Saya')
            ->assertSee('Frontend Developer')
            ->assertSee('Wawancara');
    }

    public function test_status_update_by_company_is_immediately_reflected_without_stale_cache(): void
    {
        $jobSeeker = User::factory()->create(['role' => User::ROLE_JOB_SEEKER]);
        $vacancy = $this->createVacancy('QA Engineer');

        $application = JobApplication::create([
            'job_vacancy_id' => $vacancy->id,
            'job_seeker_id' => $jobSeeker->id,
            'status' => JobApplication::STATUS_SUBMITTED,
            'status_updated_at' => null,
        ]);

        $this->actingAs($jobSeeker)
            ->get(route('jobseeker.applications.status.show', $application->id))
            ->assertOk()
            ->assertSee('Dikirim')
            ->assertSee('Lamaran terkirim, belum ada pembaruan dari perusahaan.');

        $newUpdatedAt = Carbon::create(2026, 12, 16, 16, 45, 0, config('app.timezone'));
        $application->forceFill([
            'status' => JobApplication::STATUS_ACCEPTED,
            'status_updated_at' => $newUpdatedAt,
        ])->save();

        $this->actingAs($jobSeeker)
            ->get(route('jobseeker.applications.status.show', $application->id))
            ->assertOk()
            ->assertSee('Diterima')
            ->assertSee('16 Des 2026, 23:45 WIB')
            ->assertDontSee(route('vacancies.show', $vacancy))
            ->assertDontSee('belum ada pembaruan dari perusahaan');
    }

    public function test_application_list_filters_by_wib_submission_date_and_stage_without_changing_summary(): void
    {
        $this->travelTo(Carbon::parse('2026-12-29 02:00:00', 'UTC'));
        $jobSeeker = User::factory()->create(['role' => User::ROLE_JOB_SEEKER]);
        $interviewVacancy = $this->createVacancy('Mobile Engineer');
        $earlierVacancy = $this->createVacancy('Product Designer');
        $submittedVacancy = $this->createVacancy('Business Analyst');
        $interviewApplication = JobApplication::forceCreate([
            'job_vacancy_id' => $interviewVacancy->id,
            'job_seeker_id' => $jobSeeker->id,
            'status' => JobApplication::STATUS_INTERVIEW,
            'submitted_at' => '2026-12-28 17:00:00',
            'status_updated_at' => now(),
        ]);
        JobApplication::forceCreate([
            'job_vacancy_id' => $earlierVacancy->id,
            'job_seeker_id' => $jobSeeker->id,
            'status' => JobApplication::STATUS_INTERVIEW,
            'submitted_at' => '2026-12-28 16:59:59',
            'status_updated_at' => now(),
        ]);
        JobApplication::create([
            'job_vacancy_id' => $submittedVacancy->id,
            'job_seeker_id' => $jobSeeker->id,
            'status' => JobApplication::STATUS_SUBMITTED,
        ]);

        $filters = ['period' => 'today', 'status' => JobApplication::STATUS_INTERVIEW];
        $listUrl = route('jobseeker.applications.status.index', $filters);
        $detailUrl = route('jobseeker.applications.status.show', ['id' => $interviewApplication->id, ...$filters]);

        $this->actingAs($jobSeeker)->get($listUrl)
            ->assertOk()
            ->assertSee('Total lamaran')
            ->assertViewHas('statusCounts', fn ($counts) =>
                $counts->sum() === 3 && $counts[JobApplication::STATUS_INTERVIEW] === 2
            )
            ->assertSee('1 lamaran cocok')
            ->assertSee('Mobile Engineer')
            ->assertDontSee('Product Designer')
            ->assertDontSee('Business Analyst')
            ->assertSee($detailUrl)
            ->assertDontSee('Lainnya');

        $this->getJson($listUrl)->assertOk()->assertJsonCount(3, 'applications');
        $this->get($detailUrl)->assertOk()->assertSee($listUrl);
        $this->get(route('jobseeker.applications.status.index', ['status' => JobApplication::STATUS_REJECTED]))
            ->assertOk()
            ->assertSee('Tidak ada lamaran yang cocok');
    }

    public function test_unupdated_application_shows_clear_empty_update_state(): void
    {
        $jobSeeker = User::factory()->create(['role' => User::ROLE_JOB_SEEKER]);
        $vacancy = $this->createVacancy('Product Analyst');

        $application = JobApplication::create([
            'job_vacancy_id' => $vacancy->id,
            'job_seeker_id' => $jobSeeker->id,
            'status' => JobApplication::STATUS_SUBMITTED,
            'status_updated_at' => null,
        ]);

        $this->actingAs($jobSeeker)
            ->get(route('jobseeker.applications.status.index'))
            ->assertOk()
            ->assertSee('Dikirim')
            ->assertDontSee('Diperbarui');

        $this->actingAs($jobSeeker)
            ->getJson(route('jobseeker.applications.status.show', $application->id))
            ->assertOk()
            ->assertJsonPath('application.has_status_update', false)
            ->assertJsonPath('application.status_updated_at', null)
            ->assertJsonPath('application.status_message', 'Lamaran terkirim, belum ada pembaruan dari perusahaan.');
    }

    public function test_job_seeker_cannot_view_another_job_seekers_application(): void
    {
        $owner = User::factory()->create(['role' => User::ROLE_JOB_SEEKER]);
        $otherJobSeeker = User::factory()->create(['role' => User::ROLE_JOB_SEEKER]);
        $vacancy = $this->createVacancy('Data Engineer');

        $application = JobApplication::create([
            'job_vacancy_id' => $vacancy->id,
            'job_seeker_id' => $owner->id,
            'status' => JobApplication::STATUS_PROCESSING,
            'status_updated_at' => now(),
        ]);

        $this->actingAs($otherJobSeeker)
            ->get(route('jobseeker.applications.status.show', $application->id))
            ->assertForbidden();

        $this->actingAs($otherJobSeeker)
            ->getJson(route('jobseeker.applications.status.show', $application->id))
            ->assertForbidden();

        $this->actingAs($otherJobSeeker)
            ->get(route('jobseeker.applications.status.index'))
            ->assertOk()
            ->assertDontSee('Data Engineer');
    }

    public function test_internal_company_notes_are_never_exposed_in_html_or_json(): void
    {
        $jobSeeker = User::factory()->create(['role' => User::ROLE_JOB_SEEKER]);
        $vacancy = $this->createVacancy('UI/UX Designer');

        $application = new JobApplication([
            'job_vacancy_id' => $vacancy->id,
            'job_seeker_id' => $jobSeeker->id,
            'status' => JobApplication::STATUS_REJECTED,
            'status_updated_at' => now(),
            'candidate_note' => 'Terima kasih telah melamar.',
        ]);
        $application->internal_notes = 'SKOR_HR_RAHASIA_42: kandidat kurang pengalaman backend';
        $application->save();

        $this->actingAs($jobSeeker)
            ->get(route('jobseeker.applications.status.index'))
            ->assertOk()
            ->assertDontSee('SKOR_HR_RAHASIA_42')
            ->assertDontSee('kandidat kurang pengalaman backend');

        $this->actingAs($jobSeeker)
            ->get(route('jobseeker.applications.status.show', $application->id))
            ->assertOk()
            ->assertSee('Terima kasih telah melamar.')
            ->assertDontSee('SKOR_HR_RAHASIA_42')
            ->assertDontSee('kandidat kurang pengalaman backend');

        $this->actingAs($jobSeeker)
            ->get(route('dashboard.job_seeker'))
            ->assertOk()
            ->assertDontSee('SKOR_HR_RAHASIA_42');

        $jsonIndex = $this->actingAs($jobSeeker)
            ->getJson(route('jobseeker.applications.status.index'))
            ->assertOk();
        $this->assertStringNotContainsString('SKOR_HR_RAHASIA_42', $jsonIndex->getContent());
        $this->assertArrayNotHasKey('internal_notes', $jsonIndex->json('applications.0'));

        $jsonShow = $this->actingAs($jobSeeker)
            ->getJson(route('jobseeker.applications.status.show', $application->id))
            ->assertOk();
        $this->assertStringNotContainsString('SKOR_HR_RAHASIA_42', $jsonShow->getContent());
        $this->assertArrayNotHasKey('internal_notes', $jsonShow->json('application'));
    }

    public function test_non_job_seeker_roles_and_guests_are_blocked(): void
    {
        $jobSeeker = User::factory()->create(['role' => User::ROLE_JOB_SEEKER]);
        $employer = User::factory()->create(['role' => User::ROLE_EMPLOYER]);
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $vacancy = $this->createVacancy('DevOps Engineer');

        $application = JobApplication::create([
            'job_vacancy_id' => $vacancy->id,
            'job_seeker_id' => $jobSeeker->id,
            'status' => JobApplication::STATUS_SUBMITTED,
        ]);

        $this->get(route('jobseeker.applications.status.index'))
            ->assertRedirect(route('login'));

        $this->get(route('jobseeker.applications.status.show', $application->id))
            ->assertRedirect(route('login'));

        $this->actingAs($employer)
            ->get(route('jobseeker.applications.status.index'))
            ->assertForbidden();

        $this->actingAs($employer)
            ->get(route('jobseeker.applications.status.show', $application->id))
            ->assertForbidden();

        $this->actingAs($admin)
            ->get(route('jobseeker.applications.status.index'))
            ->assertForbidden();

        $this->actingAs($admin)
            ->get(route('jobseeker.applications.status.show', $application->id))
            ->assertForbidden();
    }
}
