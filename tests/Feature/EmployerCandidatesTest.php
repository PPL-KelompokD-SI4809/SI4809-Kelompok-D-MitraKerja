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
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class EmployerCandidatesTest extends TestCase
{
    use RefreshDatabase;

    private function createPublishedVacancy(User $employer, string $position = 'Backend Engineer'): JobVacancy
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
        $vacancy->verification_decision = JobVacancy::DECISION_APPROVED;
        $vacancy->verified_at = now();
        $vacancy->published_at = now();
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
        $vacancy = $this->createPublishedVacancy($employer, 'Fullstack Developer');
        $otherVacancy = $this->createPublishedVacancy($employer, 'Lowongan Lain Milik Sama');

        $candidateOne = User::factory()->jobSeeker()->create([
            'name' => 'Rani Kartika',
            'email' => 'rani.kartika@example.test',
        ]);
        $profile = JobSeekerProfileDetail::create([
            'user_id' => $candidateOne->id,
            'headline' => 'Pengembang Aplikasi Web',
            'pronouns' => 'she/her',
            'about' => 'Membangun aplikasi untuk layanan publik.',
            'residence_details' => ['province' => 'Jawa Barat', 'city' => 'Kabupaten Bandung', 'district' => 'Rancaekek', 'postal_code' => '40394'],
            'job_preferences' => ['position' => 'System Analyst', 'location' => 'Jakarta', 'employment_types' => ['Paruh waktu'], 'work_arrangements' => ['Hybrid']],
            'education' => [
                ['school' => 'Telkom University', 'program' => 'Sistem Informasi', 'education_level' => 'S1', 'graduation_year' => 2026],
                ['school' => 'SMK Bandung', 'program' => 'Multimedia'],
                ['school' => 'SMP Bandung', 'program' => 'Umum'],
            ],
            'experience' => [['company' => 'PT Teknologi Nusantara', 'position' => 'Junior Developer', 'experience_type' => 'internship', 'started_month' => '2026-01']],
            'skills' => [
                ['name' => 'Laravel', 'level' => 'Mahir'],
                ['name' => 'PostgreSQL'],
                ['name' => 'Docker'],
                ['name' => 'Redis'],
                ['name' => ' '],
                ['name' => 'TypeScript'],
            ],
            'certifications' => [['name' => 'Sertifikasi Data', 'issuer' => 'Lembaga Pelatihan', 'credential_type' => 'certification', 'year' => 2025, 'url' => 'https://sertifikat.example.org/data']],
            'projects' => [['name' => 'Portal Layanan', 'role' => 'Pengembang', 'year' => 2026, 'description' => 'Integrasi data layanan.', 'skills' => ['Laravel']]],
            'languages' => [
                ['language_code' => 'en', 'level' => 'Menengah'],
                ['language_code' => 'id', 'level' => 'Penutur asli atau bilingual'],
                ['language_code' => 'ja', 'level' => 'Dasar'],
            ],
            'activities' => [['name' => 'Komunitas Belajar', 'role' => 'Mentor', 'activity_type' => 'volunteer', 'started_month' => '2025-12', 'ended_month' => '2026-03', 'description' => 'Mendampingi peserta belajar.']],
            'contact_details' => ['contact_phone' => '081292222333', 'contact_address' => 'Alamat jalan privat', 'contact_website' => 'https://kontak-privat.example.org'],
            'cv_path' => 'job-seeker-cvs/'.$candidateOne->id.'/rahasia-cv.pdf',
        ]);

        $candidateTwo = User::factory()->jobSeeker()->create([
            'name' => 'Dedi Kurniawan',
            'email' => 'dedi.k@example.test',
        ]);
        JobSeekerProfileDetail::create([
            'user_id' => $candidateTwo->id,
            'education' => [[], ['school' => ' ', 'program' => null]],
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
            ->assertSee('Kelola Lowongan')
            ->assertSee(route('kelola-lowongan.index'), false);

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
            ->assertSee('SMP Bandung')
            ->assertSee('Sistem Informasi')
            ->assertSee('2026')
            ->assertSee('Pengembang Aplikasi Web')
            ->assertSee('she/her')
            ->assertSee('Membangun aplikasi untuk layanan publik.')
            ->assertSee('Rancaekek, Kabupaten Bandung, Jawa Barat, Indonesia')
            ->assertSee('40394')
            ->assertSee('System Analyst')
            ->assertSee('Magang')
            ->assertSee('Januari 2026')
            ->assertSee('Masih berlangsung')
            ->assertSeeInOrder(['Keterampilan', 'Laravel', 'PostgreSQL', 'Docker', 'Redis', 'Lihat lebih banyak (1)', 'TypeScript'])
            ->assertSee('Mahir')
            ->assertSee('https://sertifikat.example.org/data')
            ->assertSee('Integrasi data layanan.')
            ->assertSeeInOrder(['Bahasa Inggris', 'Bahasa Indonesia', 'Lihat lebih banyak (1)', 'Bahasa Jepang'])
            ->assertSee('Relawan')
            ->assertSee('Maret 2026')
            ->assertSee('Mendampingi peserta belajar.')
            ->assertSee('<details class="group/profile', false)
            ->assertSee('Profil dan CV Rani Kartika')
            ->assertSee('Dikirim')
            ->assertSee('Dedi Kurniawan')
            ->assertSee('Wawancara')
            ->assertSee('aria-controls="candidate-stage-'.$appOne->id.'"', false)
            ->assertDontSee('Ringkasan JSON')
            ->assertDontSee('Pelamar Lowongan Lain')
            ->assertDontSee('081292222333')
            ->assertDontSee('Alamat jalan privat')
            ->assertDontSee('kontak-privat.example.org')
            ->assertDontSee('rahasia-cv.pdf');
        $this->assertSame(1, substr_count($response->getContent(), 'data-profile-section="education"'));
        $this->getJson(route('applications.show', $appOne->id))->assertOk();

        $profile->update(['headline' => 'Analis Sistem']);
        $this->get(route('employer.vacancies.applications', $vacancy->id))
            ->assertOk()
            ->assertSee('Analis Sistem')
            ->assertDontSee('Pengembang Aplikasi Web');

        Carbon::setTestNow();
    }

    public function test_candidate_cv_opens_inline_only_for_the_employer_of_the_matching_application(): void
    {
        Storage::fake('local');
        $employer = User::factory()->employer()->create();
        $otherEmployer = User::factory()->employer()->create();
        $candidate = User::factory()->jobSeeker()->create();
        $vacancy = $this->createPublishedVacancy($employer);
        $otherVacancy = $this->createPublishedVacancy($employer);
        $path = 'job-seeker-cvs/'.$candidate->id.'/private-file.pdf';
        $pdf = '%PDF-1.4 test fixture';
        Storage::disk('local')->put($path, $pdf);
        JobSeekerProfileDetail::create(['user_id' => $candidate->id, 'cv_path' => $path]);
        $application = JobApplication::submitFor($candidate, ['job_vacancy_id' => $vacancy->id]);
        $url = route('employer.vacancies.applications.cv', [$vacancy->id, $application->id]);

        $this->get($url)->assertRedirect(route('login'));
        $this->actingAs($otherEmployer)->get($url)->assertForbidden();
        $this->actingAs($candidate)->get($url)->assertForbidden();

        $this->actingAs($employer)
            ->get(route('employer.vacancies.applications', $vacancy->id))
            ->assertOk()
            ->assertSee($url)
            ->assertDontSee($path);
        $response = $this->get($url)
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('Content-Disposition', 'inline; filename=CV.pdf');
        $this->assertSame($pdf, $response->streamedContent());
        $this->get(route('employer.vacancies.applications.cv', [$otherVacancy->id, $application->id]))
            ->assertNotFound();

        Storage::disk('local')->delete($path);
        $this->get($url)->assertNotFound();
        $this->get(route('employer.vacancies.applications', $vacancy->id))
            ->assertOk()
            ->assertSee('CV belum tersedia')
            ->assertDontSee($url);
    }

    /**
     * Kriteria Selesai 2: Data yang ditampilkan mematuhi aturan privasi
     * (tidak membocorkan password, token, path internal CV, atau kandidat perusahaan lain).
     */
    public function test_candidates_view_and_json_never_expose_sensitive_user_or_private_storage_fields(): void
    {
        $employer = User::factory()->employer()->create();
        $vacancy = $this->createPublishedVacancy($employer, 'QA Engineer');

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
        $vacancy = $this->createPublishedVacancy($employer, 'UI Designer');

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

    public function test_candidate_filters_keep_overall_counts_and_paginate(): void
    {
        $this->travelTo(Carbon::parse('2026-12-29 02:00:00', 'UTC'));
        $employer = User::factory()->employer()->create();
        $vacancy = $this->createPublishedVacancy($employer);

        foreach (range(1, 16) as $index) {
            $candidate = User::factory()->jobSeeker()->create(['name' => 'Kandidat diproses '.$index]);
            JobApplication::submitFor($candidate, ['job_vacancy_id' => $vacancy->id])->forceFill([
                'status' => ApplicationStatus::PROCESSED->value,
                'submitted_at' => now(),
            ])->save();
        }
        $older = User::factory()->jobSeeker()->create(['name' => 'Kandidat sebelum tengah malam']);
        JobApplication::submitFor($older, ['job_vacancy_id' => $vacancy->id])->forceFill([
            'submitted_at' => '2026-12-28 16:59:59',
        ])->save();
        $filters = ['vacancy' => $vacancy->id, 'period' => 'today', 'status' => ApplicationStatus::PROCESSED->value];
        $list = route('employer.vacancies.applications', $filters);

        $this->actingAs($employer)->get($list)->assertOk()
            ->assertViewHas('statusCounts', fn ($counts) => $counts['total'] === 17)
            ->assertSee('Menampilkan 1–15 dari 16 kandidat')
            ->assertDontSee('Kandidat sebelum tengah malam');
        $this->get(route('employer.vacancies.applications', $filters + ['page' => 2]))->assertOk()
            ->assertSee('Kandidat diproses 1')->assertSee('Menampilkan 16–16 dari 16 kandidat');
        $this->get(route('employer.vacancies.applications', ['vacancy' => $vacancy->id, 'period' => 'today', 'status' => 'submitted']))
            ->assertOk()->assertSee('Tidak ada kandidat yang cocok');
        $this->getJson($list)->assertOk()->assertJsonCount(17, 'data');
    }

    /**
     * Kriteria Selesai 4: Error pemuatan database ditangani dengan status 503 dan pesan jelas.
     */
    public function test_database_load_error_returns_503_with_clear_feedback_for_web_and_json(): void
    {
        $employer = User::factory()->employer()->create();
        $vacancy = $this->createPublishedVacancy($employer, 'Data Engineer');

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

        $vacancy = $this->createPublishedVacancy($owner, 'DevOps Engineer');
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
