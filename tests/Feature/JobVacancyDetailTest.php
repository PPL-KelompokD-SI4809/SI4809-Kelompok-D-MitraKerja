<?php

namespace Tests\Feature;

use App\Enums\EmploymentType;
use App\Enums\UserRole;
use App\Enums\WorkArrangement;
use App\Models\CompanyProfile;
use App\Models\JobVacancy;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class JobVacancyDetailTest extends TestCase
{
    use RefreshDatabase;

    private function createPublishedVacancy(User $employer, array $overrides = []): JobVacancy
    {
        $vacancy = new JobVacancy(array_merge([
            'position' => 'Backend Engineer SKM64',
            'location' => 'Jakarta Selatan',
            'description' => 'Mengembangkan API layanan MitraKerja.',
            'requirements' => 'Minimal 2 tahun pengalaman Laravel.',
            'qualifications' => 'Terbiasa dengan Git dan pengujian otomatis.',
            'employment_type' => EmploymentType::FULL_TIME->value,
            'work_arrangement' => WorkArrangement::HYBRID->value,
            'required_skills' => ['PHP', 'Laravel'],
            'preferred_skills' => ['Docker'],
            'languages' => ['Bahasa Indonesia'],
            'language_levels' => ['Mahir'],
            'experience_requirements' => [['field' => 'Backend Development', 'months' => 24]],
            'education_level' => 'S1',
            'education_field' => 'Informatika',
        ], $overrides));

        $vacancy->employer_id = $employer->id;
        $vacancy->status = JobVacancy::STATUS_APPROVED;
        $vacancy->verification_decision = JobVacancy::DECISION_APPROVED;
        $vacancy->verified_at = now();
        $vacancy->published_at = now();
        $vacancy->save();

        return $vacancy;
    }

    public function test_active_published_vacancy_detail_displays_complete_database_record(): void
    {
        $employer = User::factory()->employer()->create();
        $employer->companyProfile()->forceCreate([
            'company_name' => 'PT Mitra Digital Nusantara',
            'industry' => 'Teknologi Informasi',
            'address' => 'Jakarta Selatan',
        ]);

        $vacancy = $this->createPublishedVacancy($employer);

        $response = $this->get(route('vacancies.show', $vacancy->id));

        $response->assertOk()
            ->assertSee('Backend Engineer SKM64')
            ->assertSee('PT Mitra Digital Nusantara')
            ->assertSee('Teknologi Informasi')
            ->assertSee('Jakarta Selatan')
            ->assertSee('Penuh waktu')
            ->assertSee('Hybrid')
            ->assertSee('Mengembangkan API layanan MitraKerja.')
            ->assertSee('Minimal 2 tahun pengalaman Laravel.')
            ->assertSee('Terbiasa dengan Git dan pengujian otomatis.')
            ->assertSee('PHP')
            ->assertSee('Laravel')
            ->assertSee('Docker')
            ->assertSee('Bahasa Indonesia (Mahir)')
            ->assertSee('Backend Development (24 bulan)')
            ->assertSee('S1 (Informatika)');
    }

    public function test_empty_fields_on_published_vacancy_display_belum_tersedia(): void
    {
        $employer = User::factory()->employer()->create(['name' => 'CV Polos']);
        $vacancy = $this->createPublishedVacancy($employer, [
            'position' => 'Staf Umum SKM64',
            'location' => 'Bandung',
            'description' => null,
            'requirements' => null,
            'qualifications' => null,
            'employment_type' => null,
            'work_arrangement' => null,
            'required_skills' => null,
            'preferred_skills' => null,
            'languages' => null,
            'language_levels' => null,
            'experience_requirements' => null,
            'education_level' => null,
            'education_field' => null,
        ]);

        $response = $this->get(route('vacancies.show', $vacancy->id));

        $response->assertOk()
            ->assertSee('Staf Umum SKM64')
            ->assertSee('CV Polos')
            ->assertSee('Bandung')
            ->assertSee('Bidang usaha belum tersedia')
            ->assertSee('Belum tersedia');
    }

    public function test_unknown_unapproved_rejected_and_inactive_vacancies_cannot_be_accessed_directly(): void
    {
        $employer = User::factory()->employer()->create();

        // ID tidak dikenal
        $this->get(route('vacancies.show', 999999))->assertNotFound();

        // Belum disetujui (draft, pending_verification, needs_revision)
        foreach ([
            JobVacancy::STATUS_DRAFT,
            JobVacancy::STATUS_PENDING_VERIFICATION,
            JobVacancy::STATUS_NEEDS_REVISION,
            JobVacancy::STATUS_REJECTED,
        ] as $status) {
            $v = new JobVacancy(['position' => 'Lowongan '.$status, 'location' => 'Jakarta']);
            $v->employer_id = $employer->id;
            $v->status = $status;
            $v->save();

            $this->get(route('vacancies.show', $v->id))->assertNotFound();
        }

        // Status approved tetapi nonaktif (tidak memiliki published_at / verified_at)
        $inactive = new JobVacancy(['position' => 'Lowongan Nonaktif', 'location' => 'Jakarta']);
        $inactive->employer_id = $employer->id;
        $inactive->status = JobVacancy::STATUS_APPROVED;
        $inactive->save();

        $this->get(route('vacancies.show', $inactive->id))->assertNotFound();
    }

    public function test_homepage_displays_only_published_vacancies_and_empty_state(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Belum ada lowongan yang dipublikasikan saat ini');

        $employer = User::factory()->create([
            'role' => UserRole::EMPLOYER->value,
            'name' => 'PT Mitra Utama',
        ]);

        $profile = new CompanyProfile;
        $profile->user_id = $employer->id;
        $profile->company_name = 'PT Mitra Utama Indonesia';
        $profile->industry = 'Teknologi';
        $profile->address = 'Jakarta';
        $profile->save();

        $published = $this->createPublishedVacancy($employer, [
            'position' => 'Senior Backend Engineer',
            'location' => 'Bandung',
            'employment_type' => 'penuh_waktu',
        ]);

        foreach ([
            JobVacancy::STATUS_DRAFT => 'Draft Vacancy',
            JobVacancy::STATUS_PENDING_VERIFICATION => 'Pending Vacancy',
            JobVacancy::STATUS_REJECTED => 'Rejected Vacancy',
        ] as $status => $title) {
            $v = new JobVacancy(['position' => $title, 'location' => 'Jakarta']);
            $v->employer_id = $employer->id;
            $v->status = $status;
            $v->save();
        }

        $inactive = new JobVacancy(['position' => 'Inactive Approved Vacancy', 'location' => 'Jakarta']);
        $inactive->employer_id = $employer->id;
        $inactive->status = JobVacancy::STATUS_APPROVED;
        $inactive->save();

        $this->get('/')
            ->assertOk()
            ->assertSee('Senior Backend Engineer')
            ->assertSee('PT Mitra Utama Indonesia')
            ->assertSee('Bandung')
            ->assertSee(route('vacancies.show', $published->id), false)
            ->assertDontSee('Draft Vacancy')
            ->assertDontSee('Pending Vacancy')
            ->assertDontSee('Rejected Vacancy')
            ->assertDontSee('Inactive Approved Vacancy');
    }
}
