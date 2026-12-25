<?php

namespace Tests\Feature;

use App\Enums\ApplicationStatus;
use App\Models\JobApplication;
use App\Models\JobVacancy;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class JobApplicationStorageTest extends TestCase
{
    use RefreshDatabase;

    private function createVacancy(
        User $employer,
        string $position = 'Backend Developer',
        string $status = JobVacancy::STATUS_APPROVED
    ): JobVacancy {
        $vacancy = new JobVacancy([
            'position' => $position,
            'location' => 'Bandung',
            'description' => 'Mengembangkan layanan backend aplikasi.',
            'employment_type' => 'Penuh waktu',
            'work_arrangement' => 'Hybrid',
        ]);
        $vacancy->employer_id = $employer->id;
        $vacancy->status = $status;
        $vacancy->save();

        return $vacancy;
    }

    /**
     * Kriteria Selesai 1 & 4: Lamaran terkait ke pencari kerja dan lowongan yang benar,
     * serta status awal dan waktu pengajuan tersimpan.
     */
    public function test_job_seeker_can_submit_application_with_correct_relations_initial_status_and_timestamp(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-13 14:30:00'));

        $employer = User::factory()->employer()->create(['name' => 'Akun PT Mitra']);
        $employer->companyProfile()->forceCreate([
            'company_name' => 'PT Mitra Sejahtera',
            'industry' => 'Teknologi',
            'address' => 'Bandung',
        ]);

        $jobSeeker = User::factory()->jobSeeker()->create(['name' => 'Budi Pelamar']);
        $vacancy = $this->createVacancy($employer, 'Software Engineer');

        $response = $this->actingAs($jobSeeker)->postJson(route('jobseeker.applications.store'), [
            'job_vacancy_id' => $vacancy->id,
            'cover_letter' => 'Saya memiliki pengalaman Laravel selama 2 tahun.',
        ]);

        $response->assertCreated()
            ->assertJsonPath('message', 'Lamaran berhasil dikirim.')
            ->assertJsonPath('data.job_vacancy_id', $vacancy->id)
            ->assertJsonPath('data.job_seeker_id', $jobSeeker->id)
            ->assertJsonPath('data.status', ApplicationStatus::SUBMITTED->value)
            ->assertJsonPath('data.status_label', 'Dikirim')
            ->assertJsonPath('data.vacancy.position', 'Software Engineer')
            ->assertJsonPath('data.vacancy.company_name', 'PT Mitra Sejahtera')
            ->assertJsonPath('data.job_seeker.name', 'Budi Pelamar');

        $application = JobApplication::query()->sole();
        $this->assertSame($vacancy->id, $application->job_vacancy_id);
        $this->assertSame($jobSeeker->id, $application->job_seeker_id);
        $this->assertSame(JobApplication::STATUS_SUBMITTED, $application->status);
        $this->assertNotNull($application->submitted_at);
        $this->assertTrue($application->submitted_at->equalTo(Carbon::parse('2026-12-13 14:30:00')));
        $this->assertTrue($application->jobSeeker->is($jobSeeker));
        $this->assertTrue($application->jobVacancy->is($vacancy));
        $this->assertSame(1, $jobSeeker->jobApplications()->count());
        $this->assertSame(1, $vacancy->applications()->count());
        $this->assertSame('Dikirim', $application->statusMeta()['label']);

        Carbon::setTestNow();
    }

    /**
     * Kriteria Selesai 1 & 4: Pengajuan melalui route berparameter lowongan dan form web juga berfungsi.
     */
    public function test_job_seeker_can_submit_application_via_vacancy_route_and_web_redirect(): void
    {
        $employer = User::factory()->employer()->create();
        $jobSeeker = User::factory()->jobSeeker()->create();
        $vacancy = $this->createVacancy($employer, 'UI/UX Designer');

        $this->actingAs($jobSeeker)
            ->from('/cari-lowongan')
            ->post(route('jobseeker.vacancies.apply', $vacancy->id), [
                'cover_letter' => 'Portofolio terlampir.',
            ])
            ->assertRedirect('/cari-lowongan')
            ->assertSessionHas('status', 'Lamaran berhasil dikirim.');

        $this->assertDatabaseHas('job_applications', [
            'job_vacancy_id' => $vacancy->id,
            'job_seeker_id' => $jobSeeker->id,
            'status' => JobApplication::STATUS_SUBMITTED,
        ]);
    }

    /**
     * Kriteria Selesai 2: Validasi mencegah relasi yang tidak sah
     * (lowongan tidak ada, belum disetujui, atau input manipulasi status/user/timestamp).
     */
    public function test_validation_prevents_invalid_relations_and_privileged_field_injection(): void
    {
        $employer = User::factory()->employer()->create();
        $jobSeeker = User::factory()->jobSeeker()->create();
        $otherJobSeeker = User::factory()->jobSeeker()->create();

        // 1. Lowongan tidak ditemukan
        $this->actingAs($jobSeeker)
            ->postJson(route('jobseeker.applications.store'), ['job_vacancy_id' => 999999])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['job_vacancy_id']);

        // 2. Lowongan bukan berstatus approved (draft, pending_verification, needs_revision, rejected)
        foreach ([
            JobVacancy::STATUS_DRAFT,
            JobVacancy::STATUS_PENDING_VERIFICATION,
            JobVacancy::STATUS_NEEDS_REVISION,
            JobVacancy::STATUS_REJECTED,
        ] as $nonActiveStatus) {
            $nonActiveVacancy = $this->createVacancy($employer, "Lowongan {$nonActiveStatus}", $nonActiveStatus);

            $this->actingAs($jobSeeker)
                ->postJson(route('jobseeker.applications.store'), ['job_vacancy_id' => $nonActiveVacancy->id])
                ->assertUnprocessable()
                ->assertJsonValidationErrors(['job_vacancy_id']);
        }

        // 3. Upaya menyisipkan job_seeker_id lain, status awal palsu, atau submitted_at ditolak
        $approvedVacancy = $this->createVacancy($employer, 'Data Analyst');
        $this->actingAs($jobSeeker)
            ->postJson(route('jobseeker.applications.store'), [
                'job_vacancy_id' => $approvedVacancy->id,
                'job_seeker_id' => $otherJobSeeker->id,
                'status' => JobApplication::STATUS_ACCEPTED,
                'submitted_at' => '2020-01-01 00:00:00',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['job_seeker_id', 'status', 'submitted_at']);

        // 4. Guest, employer, dan admin tidak dapat mengajukan lamaran
        auth()->logout();
        $this->postJson(route('jobseeker.applications.store'), ['job_vacancy_id' => $approvedVacancy->id])
            ->assertUnauthorized();

        $this->actingAs($employer)
            ->postJson(route('jobseeker.applications.store'), ['job_vacancy_id' => $approvedVacancy->id])
            ->assertForbidden();

        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $this->actingAs($admin)
            ->postJson(route('jobseeker.applications.store'), ['job_vacancy_id' => $approvedVacancy->id])
            ->assertForbidden();

        $this->assertDatabaseCount('job_applications', 0);
    }

    /**
     * Kriteria Selesai 3: Aturan duplikasi ditetapkan dan diterapkan di validasi maupun database.
     */
    public function test_duplicate_application_to_same_vacancy_is_prevented_by_validation_and_database(): void
    {
        $employer = User::factory()->employer()->create();
        $seekerA = User::factory()->jobSeeker()->create();
        $seekerB = User::factory()->jobSeeker()->create();

        $vacancyOne = $this->createVacancy($employer, 'Frontend Engineer');
        $vacancyTwo = $this->createVacancy($employer, 'QA Engineer');

        // Lamaran pertama berhasil
        $this->actingAs($seekerA)
            ->postJson(route('jobseeker.applications.store'), ['job_vacancy_id' => $vacancyOne->id])
            ->assertCreated();

        // Lamaran kedua oleh pencari kerja yang sama ke lowongan yang sama ditolak
        $this->actingAs($seekerA)
            ->postJson(route('jobseeker.applications.store'), ['job_vacancy_id' => $vacancyOne->id])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['job_vacancy_id'])
            ->assertJsonPath('errors.job_vacancy_id.0', 'Anda sudah mengirimkan lamaran untuk lowongan ini.');

        // Pencari kerja yang sama tetap bisa melamar ke lowongan berbeda
        $this->actingAs($seekerA)
            ->postJson(route('jobseeker.applications.store'), ['job_vacancy_id' => $vacancyTwo->id])
            ->assertCreated();

        // Pencari kerja lain tetap bisa melamar ke lowongan pertama
        $this->actingAs($seekerB)
            ->postJson(route('jobseeker.applications.store'), ['job_vacancy_id' => $vacancyOne->id])
            ->assertCreated();

        $this->assertDatabaseCount('job_applications', 3);

        // Proteksi lapisan kedua: unique index database menolak insert duplikat langsung
        $this->expectException(QueryException::class);
        JobApplication::create([
            'job_vacancy_id' => $vacancyOne->id,
            'job_seeker_id' => $seekerA->id,
        ]);
    }

    /**
     * Kriteria Selesai 5: Data hanya dapat dibaca oleh peran yang berwenang.
     */
    public function test_applications_can_only_be_read_by_authorized_roles_and_owners(): void
    {
        $employerOwner = User::factory()->employer()->create();
        $otherEmployer = User::factory()->employer()->create();
        $seekerOwner = User::factory()->jobSeeker()->create(['name' => 'Pelamar Pemilik']);
        $otherSeeker = User::factory()->jobSeeker()->create(['name' => 'Pelamar Lain']);
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $ownerVacancy = $this->createVacancy($employerOwner, 'Product Manager');
        $otherVacancy = $this->createVacancy($otherEmployer, 'System Analyst');

        $this->actingAs($seekerOwner)
            ->postJson(route('jobseeker.applications.store'), ['job_vacancy_id' => $ownerVacancy->id])
            ->assertCreated();

        $this->actingAs($otherSeeker)
            ->postJson(route('jobseeker.applications.store'), ['job_vacancy_id' => $otherVacancy->id])
            ->assertCreated();

        $ownerApplication = JobApplication::where('job_seeker_id', $seekerOwner->id)->firstOrFail();
        $otherApplication = JobApplication::where('job_seeker_id', $otherSeeker->id)->firstOrFail();

        // 1. Pencari kerja hanya bisa membaca lamarannya sendiri
        $this->actingAs($seekerOwner)
            ->getJson(route('jobseeker.applications.index'))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $ownerApplication->id);

        $this->actingAs($seekerOwner)
            ->getJson(route('applications.show', $ownerApplication->id))
            ->assertOk()
            ->assertJsonPath('data.id', $ownerApplication->id);

        $this->actingAs($seekerOwner)
            ->getJson(route('applications.show', $otherApplication->id))
            ->assertForbidden();

        $this->actingAs($seekerOwner)
            ->getJson(route('employer.vacancies.applications', $ownerVacancy->id))
            ->assertForbidden();

        // 2. Perusahaan hanya bisa membaca pelamar untuk lowongan miliknya sendiri
        $this->actingAs($employerOwner)
            ->getJson(route('employer.vacancies.applications', $ownerVacancy->id))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.job_seeker.name', 'Pelamar Pemilik');

        $this->actingAs($employerOwner)
            ->getJson(route('applications.show', $ownerApplication->id))
            ->assertOk();

        $this->actingAs($employerOwner)
            ->getJson(route('employer.vacancies.applications', $otherVacancy->id))
            ->assertForbidden();

        $this->actingAs($employerOwner)
            ->getJson(route('applications.show', $otherApplication->id))
            ->assertForbidden();

        $this->actingAs($employerOwner)
            ->getJson(route('jobseeker.applications.index'))
            ->assertForbidden();

        // 3. Admin berwenang dapat membaca detail lamaran untuk kebutuhan verifikasi/audit
        $this->actingAs($admin)
            ->getJson(route('applications.show', $ownerApplication->id))
            ->assertOk()
            ->assertJsonPath('data.id', $ownerApplication->id);

        // 4. Guest tidak dapat membaca data lamaran
        auth()->logout();
        $this->getJson(route('applications.show', $ownerApplication->id))->assertUnauthorized();
        $this->getJson(route('jobseeker.applications.index'))->assertUnauthorized();
        $this->getJson(route('employer.vacancies.applications', $ownerVacancy->id))->assertUnauthorized();
    }

    /**
     * Error database saat membaca atau menyimpan lamaran ditangani dengan status 503 yang jelas.
     */
    public function test_missing_applications_table_handles_errors_gracefully_and_migration_rollbacks_cleanly(): void
    {
        $this->assertTrue(Schema::hasTable('job_applications'));

        $employer = User::factory()->employer()->create();
        $jobSeeker = User::factory()->jobSeeker()->create();
        $vacancy = $this->createVacancy($employer, 'DevOps Engineer');

        $this->artisan('migrate:rollback', ['--path' => [
            'database/migrations/2026_12_13_000001_create_job_applications_table.php',
            'database/migrations/2026_12_16_000001_add_selection_status_fields_to_job_applications_table.php',
        ]])->assertSuccessful();
        $this->assertFalse(Schema::hasTable('job_applications'));

        $this->actingAs($jobSeeker)
            ->getJson(route('jobseeker.applications.index'))
            ->assertStatus(503)
            ->assertJson(['message' => 'Daftar lamaran gagal dimuat.']);

        $this->actingAs($employer)
            ->getJson(route('employer.vacancies.applications', $vacancy->id))
            ->assertStatus(503)
            ->assertJson(['message' => 'Daftar kandidat gagal dimuat.']);

        $this->artisan('migrate');
        $this->assertTrue(Schema::hasTable('job_applications'));
    }
}
