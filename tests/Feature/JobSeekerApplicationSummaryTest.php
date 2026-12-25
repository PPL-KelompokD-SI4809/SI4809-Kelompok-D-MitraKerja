<?php

namespace Tests\Feature;

use App\Enums\ApplicationStatus;
use App\Models\JobApplication;
use App\Models\JobVacancy;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class JobSeekerApplicationSummaryTest extends TestCase
{
    use RefreshDatabase;

    private function createVacancy(
        User $employer,
        string $position = 'Backend Developer',
        string $status = JobVacancy::STATUS_APPROVED
    ): JobVacancy {
        $vacancy = new JobVacancy([
            'position' => $position,
            'location' => 'Jakarta',
            'description' => 'Mengembangkan aplikasi web.',
            'employment_type' => 'Penuh waktu',
            'work_arrangement' => 'Hybrid',
        ]);
        $vacancy->employer_id = $employer->id;
        $vacancy->status = $status;
        $vacancy->save();

        return $vacancy;
    }

    /**
     * Kriteria Selesai 1 & 4:
     * Pengguna hanya melihat lamaran miliknya sendiri dan detail tidak membocorkan data kandidat lain.
     */
    public function test_job_seeker_only_sees_own_applications_without_leaking_other_candidates_data(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-14 10:15:00', config('app.timezone')));

        $employerA = User::factory()->employer()->create();
        $employerA->companyProfile()->forceCreate([
            'company_name' => 'PT Mitra Utama',
            'industry' => 'Teknologi',
            'address' => 'Jakarta',
        ]);

        $employerB = User::factory()->employer()->create();
        $employerB->companyProfile()->forceCreate([
            'company_name' => 'PT Rahasia Kompetitor',
            'industry' => 'Keuangan',
            'address' => 'Surabaya',
        ]);

        $sharedVacancy = $this->createVacancy($employerA, 'Fullstack Laravel Developer');
        $otherOnlyVacancy = $this->createVacancy($employerB, 'Principal Security Architect');

        $seekerA = User::factory()->jobSeeker()->create([
            'name' => 'Andi Pelamar',
            'email' => 'andi.pelamar@example.test',
        ]);
        $seekerB = User::factory()->jobSeeker()->create([
            'name' => 'Rahmat Kandidat Lain',
            'email' => 'rahmat.rahasia@example.test',
        ]);

        $this->actingAs($seekerA)->post(route('jobseeker.vacancies.apply', $sharedVacancy->id), [
            'cover_letter' => 'Pengalaman Laravel Andi 3 tahun.',
        ])->assertRedirect();

        $this->actingAs($seekerB)->post(route('jobseeker.vacancies.apply', $sharedVacancy->id), [
            'cover_letter' => 'Catatan rahasia kandidat Rahmat pada lowongan sama.',
        ])->assertRedirect();

        $this->actingAs($seekerB)->post(route('jobseeker.vacancies.apply', $otherOnlyVacancy->id), [
            'cover_letter' => 'Catatan rahasia kandidat Rahmat pada lowongan lain.',
        ])->assertRedirect();

        $response = $this->actingAs($seekerA)->get(route('jobseeker.applications.index'));

        $response->assertOk()
            ->assertSee('Ringkasan Lamaran Saya')
            ->assertSee('Fullstack Laravel Developer')
            ->assertSee('PT Mitra Utama')
            ->assertSee('14 Dec 2026, 10:15')
            ->assertSee('Dikirim')
            ->assertSee('Pengalaman Laravel Andi 3 tahun.')
            ->assertDontSee('Principal Security Architect')
            ->assertDontSee('PT Rahasia Kompetitor')
            ->assertDontSee('Rahmat Kandidat Lain')
            ->assertDontSee('rahmat.rahasia@example.test')
            ->assertDontSee('Catatan rahasia kandidat Rahmat');

        Carbon::setTestNow();
    }

    /**
     * Kriteria Selesai 1:
     * Tamu, perusahaan, dan admin tidak dapat membuka halaman ringkasan lamaran pencari kerja.
     */
    public function test_non_job_seeker_and_guest_cannot_access_job_seeker_applications_page(): void
    {
        $employer = User::factory()->employer()->create();
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->get(route('jobseeker.applications.index'))
            ->assertRedirect(route('login'));

        $this->actingAs($employer)
            ->get(route('jobseeker.applications.index'))
            ->assertForbidden();

        $this->actingAs($admin)
            ->get(route('jobseeker.applications.index'))
            ->assertForbidden();
    }

    /**
     * Kriteria Selesai 2 & 5:
     * Status sesuai data terbaru yang tersimpan dan perubahan status terlihat setelah diperbarui perusahaan.
     */
    public function test_status_updates_from_company_are_immediately_visible_on_summary_page(): void
    {
        $employer = User::factory()->employer()->create();
        $employer->companyProfile()->forceCreate([
            'company_name' => 'PT Karya Nusantara',
            'industry' => 'Teknologi',
            'address' => 'Bandung',
        ]);

        $seeker = User::factory()->jobSeeker()->create();
        $vacancy = $this->createVacancy($employer, 'QA Engineer');

        $this->actingAs($seeker)->post(route('jobseeker.vacancies.apply', $vacancy->id))
            ->assertRedirect();

        $application = JobApplication::query()->sole();

        $this->actingAs($seeker)
            ->get(route('jobseeker.applications.index'))
            ->assertOk()
            ->assertSee('QA Engineer')
            ->assertSee('Dikirim');

        foreach ([
            ApplicationStatus::PROCESSED,
            ApplicationStatus::INTERVIEW,
            ApplicationStatus::ACCEPTED,
            ApplicationStatus::REJECTED,
        ] as $nextStatus) {
            $application->status = $nextStatus->value;
            $application->save();

            $this->actingAs($seeker)
                ->get(route('jobseeker.applications.index'))
                ->assertOk()
                ->assertSee($nextStatus->label());
        }
    }

    /**
     * Kriteria Selesai 3:
     * Kondisi daftar kosong ditangani dengan tampilan informatif.
     */
    public function test_empty_application_list_shows_helpful_empty_state(): void
    {
        $seeker = User::factory()->jobSeeker()->create();

        $this->actingAs($seeker)
            ->get(route('jobseeker.applications.index'))
            ->assertOk()
            ->assertSee('Belum ada lamaran yang dikirim')
            ->assertSee('Jelajahi Lowongan')
            ->assertSee(route('vacancies.search'), false);
    }

    /**
     * Kriteria Selesai 3:
     * Error pemuatan pada halaman HTML ditangani dengan status 503 dan pesan yang jelas.
     */
    public function test_loading_error_on_html_page_is_handled_gracefully(): void
    {
        $this->assertTrue(Schema::hasTable('job_applications'));

        $seeker = User::factory()->jobSeeker()->create();

        $this->artisan('migrate:rollback', ['--path' => [
            'database/migrations/2026_12_13_000001_create_job_applications_table.php',
            'database/migrations/2026_12_16_000001_add_selection_status_fields_to_job_applications_table.php',
        ]])->assertSuccessful();
        $this->assertFalse(Schema::hasTable('job_applications'));

        $this->actingAs($seeker)
            ->get(route('jobseeker.applications.index'))
            ->assertStatus(503)
            ->assertSee('Gagal Memuat Daftar Lamaran')
            ->assertSee('Daftar lamaran gagal dimuat saat ini.');

        $this->artisan('migrate');
        $this->assertTrue(Schema::hasTable('job_applications'));
    }
}
