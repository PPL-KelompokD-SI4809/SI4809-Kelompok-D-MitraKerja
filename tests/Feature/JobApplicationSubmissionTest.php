<?php

namespace Tests\Feature;

use App\Enums\ApplicationStatus;
use App\Models\JobApplication;
use App\Models\JobVacancy;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class JobApplicationSubmissionTest extends TestCase
{
    use RefreshDatabase;

    private function createVacancy(
        User $employer,
        string $position = 'Backend Developer',
        string $status = JobVacancy::STATUS_APPROVED
    ): JobVacancy {
        $vacancy = new JobVacancy([
            'position' => $position,
            'location' => 'Jakarta Selatan',
            'description' => 'Membangun API dan layanan web.',
            'requirements' => 'Menguasai PHP dan Laravel.',
            'qualifications' => 'Minimal 1 tahun pengalaman.',
            'required_skills' => ['PHP', 'Laravel'],
            'employment_type' => 'Penuh waktu',
            'work_arrangement' => 'Hybrid',
        ]);
        $vacancy->employer_id = $employer->id;
        $vacancy->status = $status;
        if ($status === JobVacancy::STATUS_APPROVED) {
            $vacancy->verification_decision = JobVacancy::DECISION_APPROVED;
            $vacancy->verified_at = now();
            $vacancy->published_at = now();
        }
        $vacancy->save();

        return $vacancy;
    }

    public function test_job_seeker_can_view_active_vacancy_and_submit_application_with_feedback(): void
    {
        $employer = User::factory()->employer()->create();
        $employer->companyProfile()->forceCreate([
            'company_name' => 'PT Nusantara Digital',
            'industry' => 'Teknologi Informasi',
            'address' => 'Jakarta',
        ]);

        $jobSeeker = User::factory()->jobSeeker()->create();
        $vacancy = $this->createVacancy($employer, 'Laravel Developer');

        $this->actingAs($jobSeeker)
            ->get(route('vacancies.search'))
            ->assertOk()
            ->assertSee('Laravel Developer')
            ->assertSee('Lamar Sekarang')
            ->assertSee(route('vacancies.show', $vacancy->id), false);

        $this->actingAs($jobSeeker)
            ->get(route('vacancies.show', $vacancy->id))
            ->assertOk()
            ->assertSee('Laravel Developer')
            ->assertSee('PT Nusantara Digital')
            ->assertSee('Kirim Lamaran');

        $response = $this->actingAs($jobSeeker)
            ->followingRedirects()
            ->from(route('vacancies.show', $vacancy->id))
            ->post(route('jobseeker.vacancies.apply', $vacancy->id), [
                'cover_letter' => 'Saya siap bergabung dan berkontribusi.',
            ]);

        $response->assertOk()
            ->assertSee('Lamaran berhasil dikirim.')
            ->assertSee('Sudah Dilamar')
            ->assertSee('Dikirim');

        $application = JobApplication::query()->sole();
        $this->assertSame($vacancy->id, $application->job_vacancy_id);
        $this->assertSame($jobSeeker->id, $application->job_seeker_id);
        $this->assertSame(ApplicationStatus::SUBMITTED->value, $application->status);
        $this->assertSame('Saya siap bergabung dan berkontribusi.', $application->cover_letter);
        $this->assertNotNull($application->submitted_at);
    }

    public function test_only_job_seeker_can_apply_and_other_roles_or_guests_are_blocked(): void
    {
        $employer = User::factory()->employer()->create();
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $vacancy = $this->createVacancy($employer, 'Product Designer');

        // Guest sees login prompt, cannot submit application
        $this->get(route('vacancies.search'))
            ->assertOk()
            ->assertSee('Masuk untuk Melamar')
            ->assertDontSee('Kirim Lamaran');

        $this->get(route('vacancies.show', $vacancy->id))
            ->assertOk()
            ->assertSee('Masuk untuk Melamar')
            ->assertDontSee('Kirim Lamaran');

        $this->post(route('jobseeker.vacancies.apply', $vacancy->id))
            ->assertRedirect(route('login'));

        // Employer cannot apply
        $this->actingAs($employer)
            ->get(route('vacancies.show', $vacancy->id))
            ->assertOk()
            ->assertSee('Hanya akun pencari kerja yang dapat mengirim lamaran.')
            ->assertDontSee('Kirim Lamaran');

        $this->actingAs($employer)
            ->post(route('jobseeker.vacancies.apply', $vacancy->id))
            ->assertForbidden();

        // Admin cannot apply
        $this->actingAs($admin)
            ->get(route('vacancies.show', $vacancy->id))
            ->assertOk()
            ->assertSee('Hanya akun pencari kerja yang dapat mengirim lamaran.')
            ->assertDontSee('Kirim Lamaran');

        $this->actingAs($admin)
            ->post(route('jobseeker.vacancies.apply', $vacancy->id))
            ->assertForbidden();

        $this->assertDatabaseCount('job_applications', 0);
    }

    public function test_inactive_or_unapproved_vacancies_cannot_be_viewed_or_applied_to(): void
    {
        $employer = User::factory()->employer()->create();
        $jobSeeker = User::factory()->jobSeeker()->create();

        foreach ([
            JobVacancy::STATUS_DRAFT,
            JobVacancy::STATUS_PENDING_VERIFICATION,
            JobVacancy::STATUS_NEEDS_REVISION,
            JobVacancy::STATUS_REJECTED,
        ] as $status) {
            $vacancy = $this->createVacancy($employer, "Posisi {$status}", $status);

            $this->actingAs($jobSeeker)
                ->get(route('vacancies.search'))
                ->assertOk()
                ->assertDontSee("Posisi {$status}");

            $this->actingAs($jobSeeker)
                ->get(route('vacancies.show', $vacancy->id))
                ->assertNotFound();

            $this->actingAs($jobSeeker)
                ->from(route('vacancies.search'))
                ->post(route('jobseeker.vacancies.apply', $vacancy->id))
                ->assertRedirect(route('vacancies.search'))
                ->assertSessionHasErrors('job_vacancy_id');

            $this->actingAs($jobSeeker)
                ->followingRedirects()
                ->from(route('vacancies.search'))
                ->post(route('jobseeker.vacancies.apply', $vacancy->id))
                ->assertOk()
                ->assertSee('Lamaran tidak dapat dikirim:')
                ->assertSee('Lowongan tidak tersedia untuk menerima lamaran.');
        }

        $this->assertDatabaseCount('job_applications', 0);
    }

    public function test_duplicate_application_shows_clear_feedback_and_prevents_second_record(): void
    {
        $employer = User::factory()->employer()->create();
        $jobSeeker = User::factory()->jobSeeker()->create();
        $vacancy = $this->createVacancy($employer, 'QA Automation');

        $this->actingAs($jobSeeker)
            ->post(route('jobseeker.vacancies.apply', $vacancy->id))
            ->assertRedirect();

        $this->actingAs($jobSeeker)
            ->get(route('vacancies.search'))
            ->assertOk()
            ->assertSee('Sudah Dilamar')
            ->assertDontSee('Lamar Sekarang');

        $this->actingAs($jobSeeker)
            ->followingRedirects()
            ->from(route('vacancies.show', $vacancy->id))
            ->post(route('jobseeker.vacancies.apply', $vacancy->id))
            ->assertOk()
            ->assertSee('Lamaran tidak dapat dikirim:')
            ->assertSee('Anda sudah mengirimkan lamaran untuk lowongan ini.');

        $this->assertDatabaseCount('job_applications', 1);
    }

    public function test_job_seeker_dashboard_links_to_vacancy_search(): void
    {
        $jobSeeker = User::factory()->jobSeeker()->create();

        $this->actingAs($jobSeeker)
            ->get(route('dashboard.job_seeker'))
            ->assertOk()
            ->assertSee('href="'.route('vacancies.search').'"', false);
    }
}
