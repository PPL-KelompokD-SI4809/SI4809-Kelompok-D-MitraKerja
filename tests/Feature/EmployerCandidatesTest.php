<?php

namespace Tests\Feature;

use App\Enums\ApplicationStatus;
use App\Models\JobApplication;
use App\Models\JobSeekerProfileDetail;
use App\Models\JobVacancy;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class EmployerCandidatesTest extends TestCase
{
    use RefreshDatabase;

    private function createApprovedVacancy(User $employer, string $position = 'Backend Engineer'): JobVacancy
    {
        $vacancy = new JobVacancy([
            'position' => $position,
            'location' => 'Bandung',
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
     * Kriteria Selesai 1 & 3: Perusahaan dapat membuka halaman kandidat pada lowongan miliknya,
     * melihat ringkasan lamaran, kualifikasi relevan, dan status lamaran sesuai penyimpanan.
     */
    public function test_owning_employer_can_view_candidates_list_with_stored_status_and_summary(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-23 09:15:00'));

        $employer = User::factory()->employer()->create();
        $vacancy = $this->createApprovedVacancy($employer, 'Fullstack Developer');
        $otherVacancy = $this->createApprovedVacancy($employer, 'Lowongan Lain Milik Sama');

        $candidateOne = User::factory()->jobSeeker()->create([
            'name' => 'Rani Kartika',
            'email' => 'rani.kartika@example.test',
        ]);
        JobSeekerProfileDetail::create([
            'user_id' => $candidateOne->id,
            'education' => [['school' => 'Telkom University', 'program' => 'S1 Sistem Informasi']],
            'experience' => [['company' => 'PT Teknologi Nusantara', 'position' => 'Junior Developer']],
            'skills' => [['name' => 'Laravel'], ['name' => 'PostgreSQL']],
            'cv_path' => 'job-seeker-cvs/'.$candidateOne->id.'/rahasia-cv.pdf',
        ]);

        $candidateTwo = User::factory()->jobSeeker()->create([
            'name' => 'Dedi Kurniawan',
            'email' => 'dedi.k@example.test',
        ]);

        $otherVacancyCandidate = User::factory()->jobSeeker()->create([
            'name' => 'Pelamar Lowongan Lain',
            'email' => 'pelamar.lain@example.test',
        ]);

        $appOne = JobApplication::submitFor($candidateOne, [
            'job_vacancy_id' => $vacancy->id,
            'cover_letter' => 'Saya berpengalaman membangun REST API dengan Laravel.',
        ]);

        $appTwo = JobApplication::submitFor($candidateTwo, [
            'job_vacancy_id' => $vacancy->id,
            'cover_letter' => 'Siap bergabung dalam tim.',
        ]);
        $appTwo->forceFill([
            'status' => ApplicationStatus::INTERVIEW->value,
            'status_updated_at' => now(),
        ])->save();

        // Pelamar untuk lowongan lain milik perusahaan yang sama tidak boleh muncul di lowongan ini
        JobApplication::submitFor($otherVacancyCandidate, [
            'job_vacancy_id' => $otherVacancy->id,
            'cover_letter' => 'Lamaran untuk posisi berbeda.',
        ]);

        // Tautan navigasi tersedia di dashboard, daftar lowongan, dan detail lowongan
        $this->actingAs($employer)
            ->get(route('dashboard.employer'))
            ->assertOk()
            ->assertSee('Lihat kandidat per lowongan');

        $this->get(route('kelola-lowongan.index'))
            ->assertOk()
            ->assertSee(route('employer.vacancies.applications', $vacancy->id), false);

        $this->get(route('kelola-lowongan.show', $vacancy->id))
            ->assertOk()
            ->assertSee(route('employer.vacancies.applications', $vacancy->id), false)
            ->assertSee('Lihat kandidat');

        // Halaman daftar kandidat lowongan target menampilkan kedua pelamar beserta status sesuai DB
        $response = $this->get(route('employer.vacancies.applications', $vacancy->id));

        $response->assertOk()
            ->assertSee('Fullstack Developer')
            ->assertSee('Rani Kartika')
            ->assertSee('rani.kartika@example.test')
            ->assertSee('Saya berpengalaman membangun REST API dengan Laravel.')
            ->assertSee('Telkom University')
            ->assertSee('Laravel, PostgreSQL')
            ->assertSee('Dikirim')
            ->assertSee('Dedi Kurniawan')
            ->assertSee('Wawancara')
            ->assertSee(route('applications.show', $appOne->id), false)
            ->assertDontSee('Pelamar Lowongan Lain')
            ->assertDontSee('rahasia-cv.pdf');

        Carbon::setTestNow();
    }

    /**
     * Kriteria Selesai 2: Data yang ditampilkan mematuhi aturan privasi
     * (tidak membocorkan password, token, path internal CV, atau kandidat perusahaan lain).
     */
    public function test_candidates_view_and_json_never_expose_sensitive_user_or_private_storage_fields(): void
    {
        $employer = User::factory()->employer()->create();
        $vacancy = $this->createApprovedVacancy($employer, 'QA Engineer');

        $candidate = User::factory()->jobSeeker()->create([
            'name' => 'Sari Melati',
            'email' => 'sari.melati@example.test',
        ]);
        JobSeekerProfileDetail::create([
            'user_id' => $candidate->id,
            'cv_path' => 'job-seeker-cvs/'.$candidate->id.'/private-file.pdf',
        ]);

        JobApplication::submitFor($candidate, [
            'job_vacancy_id' => $vacancy->id,
            'cover_letter' => 'Pengalaman QA manual dan otomatis.',
        ]);

        $this->actingAs($employer)
            ->get(route('employer.vacancies.applications', $vacancy->id))
            ->assertOk()
            ->assertSee('Sari Melati')
            ->assertDontSee('private-file.pdf')
            ->assertDontSee($candidate->password);

        $json = $this->getJson(route('employer.vacancies.applications', $vacancy->id))
            ->assertOk()
            ->json('data.0');

        $this->assertArrayNotHasKey('password', $json['job_seeker']);
        $this->assertArrayNotHasKey('remember_token', $json['job_seeker']);
        $this->assertArrayNotHasKey('internal_notes', $json);
    }

    /**
     * Kriteria Selesai 4: Kondisi belum ada kandidat ditangani dengan tampilan informatif.
     */
    public function test_empty_candidates_state_is_displayed_gracefully(): void
    {
        $employer = User::factory()->employer()->create();
        $vacancy = $this->createApprovedVacancy($employer, 'UI Designer');

        $this->actingAs($employer)
            ->get(route('employer.vacancies.applications', $vacancy->id))
            ->assertOk()
            ->assertSee('UI Designer')
            ->assertSee('Belum ada kandidat yang melamar')
            ->assertSee('Total Kandidat');

        $this->getJson(route('employer.vacancies.applications', $vacancy->id))
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    /**
     * Kriteria Selesai 4: Error pemuatan database ditangani dengan status 503 dan pesan jelas.
     */
    public function test_database_load_error_returns_503_with_clear_feedback_for_web_and_json(): void
    {
        $employer = User::factory()->employer()->create();
        $vacancy = $this->createApprovedVacancy($employer, 'Data Engineer');

        Schema::drop('job_applications');

        $this->actingAs($employer)
            ->get(route('employer.vacancies.applications', $vacancy->id))
            ->assertStatus(503)
            ->assertSee('Gagal Memuat Daftar Kandidat')
            ->assertSee('Muat Ulang');

        $this->actingAs($employer)
            ->getJson(route('employer.vacancies.applications', $vacancy->id))
            ->assertStatus(503)
            ->assertJson(['message' => 'Daftar kandidat gagal dimuat.']);
    }

    /**
     * Kriteria Selesai 5: Akses lintas perusahaan, peran lain, dan tamu ditolak.
     */
    public function test_cross_employer_other_roles_and_guest_access_are_rejected(): void
    {
        $owner = User::factory()->employer()->create();
        $otherEmployer = User::factory()->employer()->create();
        $jobSeeker = User::factory()->jobSeeker()->create(['name' => 'Pelamar Rahasia']);
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $vacancy = $this->createApprovedVacancy($owner, 'DevOps Engineer');
        $application = JobApplication::submitFor($jobSeeker, [
            'job_vacancy_id' => $vacancy->id,
            'cover_letter' => 'Dokumen lamaran rahasia.',
        ]);

        // Guest ditolak
        $this->get(route('employer.vacancies.applications', $vacancy->id))->assertRedirect(route('login'));
        $this->getJson(route('employer.vacancies.applications', $vacancy->id))->assertUnauthorized();

        // Perusahaan lain ditolak (Web 403 & JSON 403) dan tidak bisa melihat nama pelamar
        $this->actingAs($otherEmployer)
            ->get(route('employer.vacancies.applications', $vacancy->id))
            ->assertForbidden()
            ->assertDontSee('Pelamar Rahasia');

        $this->actingAs($otherEmployer)
            ->getJson(route('employer.vacancies.applications', $vacancy->id))
            ->assertForbidden();

        $this->actingAs($otherEmployer)
            ->getJson(route('applications.show', $application->id))
            ->assertForbidden();

        // Pencari kerja & Admin ditolak pada route khusus perusahaan
        $this->actingAs($jobSeeker)
            ->get(route('employer.vacancies.applications', $vacancy->id))
            ->assertForbidden();

        $this->actingAs($admin)
            ->get(route('employer.vacancies.applications', $vacancy->id))
            ->assertForbidden();
    }
}
