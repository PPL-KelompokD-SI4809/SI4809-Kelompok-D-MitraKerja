<?php

namespace Tests\Feature;

use App\Enums\ApplicationStatus;
use App\Models\JobApplication;
use App\Models\JobVacancy;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApplicationSelectionFlowTest extends TestCase
{
    use RefreshDatabase;

    private function createPublishedVacancy(User $employer, string $position = 'Software Engineer'): JobVacancy
    {
        $vacancy = new JobVacancy([
            'position' => $position,
            'location' => 'Jakarta',
            'description' => 'Mengembangkan aplikasi web.',
        ]);
        $vacancy->employer_id = $employer->id;
        $vacancy->status = JobVacancy::STATUS_APPROVED;
        $vacancy->verification_decision = JobVacancy::DECISION_APPROVED;
        $vacancy->verified_at = now();
        $vacancy->published_at = now();
        $vacancy->save();

        return $vacancy;
    }

    public function test_skm76_application_submission_duplication_and_invalid_vacancy_guards(): void
    {
        $employer = User::factory()->employer()->create();
        $activeVacancy = $this->createPublishedVacancy($employer, 'QA Engineer SKM76');

        $draftVacancy = new JobVacancy(['position' => 'Draft QA', 'location' => 'Jakarta']);
        $draftVacancy->employer_id = $employer->id;
        $draftVacancy->status = JobVacancy::STATUS_DRAFT;
        $draftVacancy->save();

        $jobSeeker = User::factory()->jobSeeker()->create();

        // 1. Pencari kerja melamar lowongan aktif & disetujui
        $this->actingAs($jobSeeker)
            ->from(route('vacancies.show', $activeVacancy->id))
            ->post(route('jobseeker.vacancies.apply', $activeVacancy->id), [
                'cover_letter' => 'Saya berpengalaman di pengujian otomatis.',
            ])
            ->assertRedirect(route('vacancies.show', $activeVacancy->id))
            ->assertSessionHas('status', 'Lamaran berhasil dikirim.');

        $this->assertDatabaseHas('job_applications', [
            'job_vacancy_id' => $activeVacancy->id,
            'job_seeker_id' => $jobSeeker->id,
            'status' => ApplicationStatus::SUBMITTED->value,
        ]);

        // 2. Duplikasi lamaran ditolak dan tidak membuat baris kedua
        $this->actingAs($jobSeeker)
            ->from(route('vacancies.show', $activeVacancy->id))
            ->post(route('jobseeker.vacancies.apply', $activeVacancy->id))
            ->assertRedirect(route('vacancies.show', $activeVacancy->id))
            ->assertSessionHasErrors('job_vacancy_id');

        $this->assertDatabaseCount('job_applications', 1);

        // 3. Melamar ke lowongan draft / belum disetujui ditolak backend
        $this->actingAs($jobSeeker)
            ->postJson(route('jobseeker.vacancies.apply', $draftVacancy->id))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('job_vacancy_id');

        $this->assertDatabaseCount('job_applications', 1);
    }

    public function test_skm76_employer_candidate_isolation_and_job_seeker_status_visibility(): void
    {
        $employer1 = User::factory()->employer()->create(['name' => 'PT Pemilik']);
        $employer2 = User::factory()->employer()->create(['name' => 'PT Lain']);
        $vacancy = $this->createPublishedVacancy($employer1, 'Product Analyst SKM76');

        $jobSeeker1 = User::factory()->jobSeeker()->create(['name' => 'Pelamar Satu']);
        $jobSeeker2 = User::factory()->jobSeeker()->create(['name' => 'Pelamar Dua']);

        $app1 = JobApplication::submitFor($jobSeeker1, ['job_vacancy_id' => $vacancy->id, 'cover_letter' => 'Lamaran 1']);
        $app2 = JobApplication::submitFor($jobSeeker2, ['job_vacancy_id' => $vacancy->id, 'cover_letter' => 'Lamaran 2']);

        // Perusahaan pemilik melihat daftar kandidat dan detail lamaran
        $this->actingAs($employer1)
            ->getJson(route('employer.vacancies.applications', $vacancy->id))
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->actingAs($employer1)
            ->getJson(route('applications.show', $app1->id))
            ->assertOk()
            ->assertJsonPath('data.job_seeker.name', 'Pelamar Satu');

        // Perusahaan lain ditolak (403) pada daftar kandidat dan detail lamaran
        $this->actingAs($employer2)
            ->getJson(route('employer.vacancies.applications', $vacancy->id))
            ->assertForbidden();

        $this->actingAs($employer2)
            ->getJson(route('applications.show', $app1->id))
            ->assertForbidden();

        // Pembaruan tahap seleksi untuk Pelamar Satu tidak mengubah Pelamar Dua
        $app1->forceFill([
            'status' => ApplicationStatus::INTERVIEW->value,
            'status_updated_at' => now(),
            'candidate_note' => 'Jadwal wawancara hari Senin pukul 10.00.',
            'internal_notes' => 'Catatan internal rahasia HRD.',
        ])->save();

        // Pelamar 1 melihat status terbaru dan catatan kandidat (bukan internal_notes)
        $this->actingAs($jobSeeker1)
            ->get(route('jobseeker.applications.status.index'))
            ->assertOk()
            ->assertSee('Product Analyst SKM76')
            ->assertSee('Wawancara')
            ->assertDontSee('Catatan internal rahasia HRD.');

        $this->actingAs($jobSeeker1)
            ->get(route('jobseeker.applications.status.show', $app1->id))
            ->assertOk()
            ->assertSee('Jadwal wawancara hari Senin pukul 10.00.')
            ->assertDontSee('Catatan internal rahasia HRD.');

        // Pelamar 2 tetap berstatus Dikirim
        $this->actingAs($jobSeeker2)
            ->get(route('jobseeker.applications.status.index'))
            ->assertOk()
            ->assertViewHas('applications', fn ($applications) =>
                $applications->pluck('status', 'id')->all() === [$app2->id => ApplicationStatus::SUBMITTED->value]
            );

        // Pelamar 2 tidak boleh mengakses detail lamaran Pelamar 1
        $this->actingAs($jobSeeker2)
            ->get(route('jobseeker.applications.status.show', $app1->id))
            ->assertForbidden();
    }
}
