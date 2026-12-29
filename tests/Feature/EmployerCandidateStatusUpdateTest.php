<?php

namespace Tests\Feature;

use App\Enums\ApplicationStatus;
use App\Models\JobApplication;
use App\Models\JobVacancy;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class EmployerCandidateStatusUpdateTest extends TestCase
{
    use RefreshDatabase;

    private function createApprovedVacancy(User $employer, string $position = 'Backend Engineer'): JobVacancy
    {
        $vacancy = new JobVacancy([
            'position' => $position,
            'location' => 'Jakarta',
            'description' => 'Mengembangkan layanan web.',
            'employment_type' => 'Penuh waktu',
            'work_arrangement' => 'Hybrid',
        ]);
        $vacancy->employer_id = $employer->id;
        $vacancy->status = JobVacancy::STATUS_APPROVED;
        $vacancy->save();

        return $vacancy;
    }

    /**
     * Kriteria Selesai 1, 2, 3, & 5:
     * Perusahaan pemilik lowongan dapat memperbarui tahap seleksi kandidat menggunakan
     * status yang disepakati, tersimpan dengan timestamp, dan terbaca pada tampilan terkait.
     */
    public function test_owning_employer_can_update_candidate_status_and_read_updated_result(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-25 10:00:00'));

        $employer = User::factory()->employer()->create();
        $vacancy = $this->createApprovedVacancy($employer, 'Product Engineer');

        $candidateOne = User::factory()->jobSeeker()->create(['name' => 'Ayu Lestari']);
        $candidateTwo = User::factory()->jobSeeker()->create(['name' => 'Budi Santoso']);

        $appOne = JobApplication::submitFor($candidateOne, [
            'job_vacancy_id' => $vacancy->id,
            'cover_letter' => 'Pengalaman 3 tahun di Laravel.',
        ]);
        $appTwo = JobApplication::submitFor($candidateTwo, [
            'job_vacancy_id' => $vacancy->id,
            'cover_letter' => 'Pengalaman 2 tahun di QA.',
        ]);

        // Perbarui status kandidat 1 lewat form Web ke 'interview' + catatan kandidat
        $this->actingAs($employer)
            ->patch(route('employer.vacancies.applications.update-status', [$vacancy->id, $appOne->id]), [
                'status' => ApplicationStatus::INTERVIEW->value,
                'candidate_note' => 'Wawancara teknis dijadwalkan hari Senin pukul 10.00 WIB.',
            ])
            ->assertRedirect(route('employer.vacancies.applications', $vacancy->id))
            ->assertSessionHas('status', 'Tahap seleksi kandidat berhasil diperbarui.');

        $this->assertDatabaseHas('job_applications', [
            'id' => $appOne->id,
            'status' => ApplicationStatus::INTERVIEW->value,
            'candidate_note' => 'Wawancara teknis dijadwalkan hari Senin pukul 10.00 WIB.',
        ]);

        $appOne->refresh();
        $this->assertNotNull($appOne->status_updated_at);

        // Kandidat 2 tetap di status awal ('submitted')
        $this->assertDatabaseHas('job_applications', [
            'id' => $appTwo->id,
            'status' => ApplicationStatus::SUBMITTED->value,
        ]);

        // Hasil pembaruan terbaca di halaman daftar kandidat perusahaan
        $this->actingAs($employer)
            ->get(route('employer.vacancies.applications', $vacancy->id))
            ->assertOk()
            ->assertSee('Ayu Lestari')
            ->assertSee('Wawancara')
            ->assertSee('Wawancara teknis dijadwalkan hari Senin pukul 10.00 WIB.');

        // Hasil pembaruan terbaca di tampilan status lamaran pencari kerja
        $this->actingAs($candidateOne)
            ->get(route('jobseeker.applications.status.index'))
            ->assertOk()
            ->assertSee('Product Engineer')
            ->assertSee('Wawancara');

        $this->actingAs($candidateOne)
            ->get(route('jobseeker.applications.status.show', $appOne->id))
            ->assertOk()
            ->assertSee('Wawancara')
            ->assertSee('Wawancara teknis dijadwalkan hari Senin pukul 10.00 WIB.');

        // Pembaruan via JSON API ke seluruh status valid yang disepakati juga berhasil
        foreach ([
            ApplicationStatus::PROCESSED->value => 'Diproses',
            ApplicationStatus::ACCEPTED->value => 'Diterima',
            ApplicationStatus::REJECTED->value => 'Ditolak',
            ApplicationStatus::SUBMITTED->value => 'Dikirim',
        ] as $statusValue => $expectedLabel) {
            $this->actingAs($employer)
                ->patchJson(route('employer.vacancies.applications.update-status', [$vacancy->id, $appOne->id]), [
                    'status' => $statusValue,
                ])
                ->assertOk()
                ->assertJsonPath('data.status', $statusValue)
                ->assertJsonPath('data.status_label', $expectedLabel);
        }

        Carbon::setTestNow();
    }

    /**
     * Kriteria Selesai 4: Status yang tidak diizinkan atau kosong ditolak.
     */
    public function test_disallowed_or_invalid_selection_statuses_are_rejected(): void
    {
        $employer = User::factory()->employer()->create();
        $vacancy = $this->createApprovedVacancy($employer);
        $candidate = User::factory()->jobSeeker()->create();
        $application = JobApplication::submitFor($candidate, ['job_vacancy_id' => $vacancy->id]);

        foreach (['hired', 'approved', 'pending', 'archived', ''] as $invalidStatus) {
            $this->actingAs($employer)
                ->patchJson(route('employer.vacancies.applications.update-status', [$vacancy->id, $application->id]), [
                    'status' => $invalidStatus,
                ])
                ->assertUnprocessable()
                ->assertJsonValidationErrors('status');
        }

        // Redirect + session errors untuk request Web biasa
        $this->actingAs($employer)
            ->from(route('employer.vacancies.applications', $vacancy->id))
            ->patch(route('employer.vacancies.applications.update-status', [$vacancy->id, $application->id]), [
                'status' => 'tahap_baru_tidak_sah',
                'candidate_note' => 'Catatan masih bisa diperbaiki.',
            ])
            ->assertRedirect(route('employer.vacancies.applications', $vacancy->id))
            ->assertSessionHasErrors('status');

        $this->get(route('employer.vacancies.applications', $vacancy->id))->assertOk()
            ->assertSee('id="candidate-stage-'.$application->id.'" data-employer-dialog', false)
            ->assertSee('data-employer-dialog-open', false)
            ->assertSee('Catatan masih bisa diperbaiki.');

        $this->assertDatabaseHas('job_applications', [
            'id' => $application->id,
            'status' => ApplicationStatus::SUBMITTED->value,
        ]);
    }

    /**
     * Kriteria Selesai 2: Hanya perusahaan pemilik lowongan yang dapat memperbarui status kandidatnya.
     */
    public function test_other_employer_non_employer_guest_and_cross_vacancy_updates_are_rejected(): void
    {
        $ownerEmployer = User::factory()->employer()->create();
        $otherEmployer = User::factory()->employer()->create();
        $jobSeeker = User::factory()->jobSeeker()->create();
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $ownerVacancy = $this->createApprovedVacancy($ownerEmployer, 'Lowongan Pemilik');
        $secondOwnerVacancy = $this->createApprovedVacancy($ownerEmployer, 'Lowongan Pemilik Kedua');
        $application = JobApplication::submitFor($jobSeeker, ['job_vacancy_id' => $ownerVacancy->id]);

        // Perusahaan lain ditolak 403 (Web & JSON)
        $this->actingAs($otherEmployer)
            ->patch(route('employer.vacancies.applications.update-status', [$ownerVacancy->id, $application->id]), [
                'status' => ApplicationStatus::ACCEPTED->value,
            ])
            ->assertForbidden();

        $this->actingAs($otherEmployer)
            ->patchJson(route('employer.vacancies.applications.update-status', [$ownerVacancy->id, $application->id]), [
                'status' => ApplicationStatus::ACCEPTED->value,
            ])
            ->assertForbidden();

        // Pencari kerja dan admin ditolak 403
        $this->actingAs($jobSeeker)
            ->patchJson(route('employer.vacancies.applications.update-status', [$ownerVacancy->id, $application->id]), [
                'status' => ApplicationStatus::ACCEPTED->value,
            ])
            ->assertForbidden();

        $this->actingAs($admin)
            ->patchJson(route('employer.vacancies.applications.update-status', [$ownerVacancy->id, $application->id]), [
                'status' => ApplicationStatus::ACCEPTED->value,
            ])
            ->assertForbidden();

        // Guest ditolak
        auth()->logout();
        $this->patch(route('employer.vacancies.applications.update-status', [$ownerVacancy->id, $application->id]), [
            'status' => ApplicationStatus::ACCEPTED->value,
        ])->assertRedirect('/masuk');

        // Akses lintas lowongan (lamaran milik lowongan A diakses lewat URL lowongan B) ditolak 404
        $this->actingAs($ownerEmployer)
            ->patchJson(route('employer.vacancies.applications.update-status', [$secondOwnerVacancy->id, $application->id]), [
                'status' => ApplicationStatus::PROCESSED->value,
            ])
            ->assertNotFound();

        $this->assertDatabaseHas('job_applications', [
            'id' => $application->id,
            'status' => ApplicationStatus::SUBMITTED->value,
        ]);
    }
}
