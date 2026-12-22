<?php

namespace Tests\Feature;

use App\Enums\EmploymentType;
use App\Enums\WorkArrangement;
use App\Models\JobSeekerProfileDetail;
use App\Models\JobVacancy;
use App\Models\User;
use App\Services\VacancyMatcher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VacancySearchFilterMatchVerificationTest extends TestCase
{
    use RefreshDatabase;

    private function createPublished(User $employer, array $attrs): JobVacancy
    {
        $vacancy = new JobVacancy($attrs);
        $vacancy->employer_id = $employer->id;
        $vacancy->status = JobVacancy::STATUS_APPROVED;
        $vacancy->verification_decision = JobVacancy::DECISION_APPROVED;
        $vacancy->verified_at = now();
        $vacancy->published_at = now();
        $vacancy->save();

        return $vacancy;
    }

    public function test_skm69_search_filter_and_exclusion_of_unpublished_vacancies(): void
    {
        $employer = User::factory()->employer()->create();
        $employer->companyProfile()->forceCreate([
            'company_name' => 'PT Telkom Nusantara',
            'industry' => 'Teknologi',
            'address' => 'Bandung',
        ]);

        $v1 = $this->createPublished($employer, [
            'position' => 'Analis Data Senior',
            'description' => 'Mengolah data Python dan SQL harian.',
            'location' => 'Bandung',
            'employment_type' => EmploymentType::FULL_TIME->value,
            'work_arrangement' => WorkArrangement::HYBRID->value,
        ]);

        $v2 = $this->createPublished($employer, [
            'position' => 'Staf Administrasi',
            'description' => 'Pengarsipan dokumen operasional.',
            'location' => 'Jakarta Selatan',
            'employment_type' => EmploymentType::PART_TIME->value,
            'work_arrangement' => WorkArrangement::ON_SITE->value,
        ]);

        // Unapproved, rejected, and inactive vacancies
        foreach ([
            ['Draft Lowongan Rahasia', JobVacancy::STATUS_DRAFT, false],
            ['Pending Lowongan Rahasia', JobVacancy::STATUS_PENDING_VERIFICATION, false],
            ['Ditolak Lowongan Rahasia', JobVacancy::STATUS_REJECTED, false],
            ['Nonaktif Approved Rahasia', JobVacancy::STATUS_APPROVED, false],
        ] as [$title, $status, $published]) {
            $hidden = new JobVacancy([
                'position' => $title,
                'description' => 'Mengolah data Python dan SQL harian.',
                'location' => 'Bandung',
                'employment_type' => EmploymentType::FULL_TIME->value,
                'work_arrangement' => WorkArrangement::HYBRID->value,
            ]);
            $hidden->employer_id = $employer->id;
            $hidden->status = $status;
            $hidden->save();
        }

        // 1. Pencarian kosong -> semua lowongan aktif & terpublikasi tampil, nonaktif/ditolak/draft tidak tampil
        $this->get(route('vacancies.search'))
            ->assertOk()
            ->assertSee('Analis Data Senior')
            ->assertSee('Staf Administrasi')
            ->assertDontSee('Draft Lowongan Rahasia')
            ->assertDontSee('Pending Lowongan Rahasia')
            ->assertDontSee('Ditolak Lowongan Rahasia')
            ->assertDontSee('Nonaktif Approved Rahasia');

        // 2. Pencarian judul dengan variasi huruf besar/kecil & spasi
        $this->get(route('vacancies.search', ['q' => '  analis DATA  ']))
            ->assertOk()
            ->assertSee('Analis Data Senior')
            ->assertDontSee('Staf Administrasi');

        // 3. Pencarian kata kunci pada deskripsi
        $this->get(route('vacancies.search', ['q' => 'pengarsipan']))
            ->assertOk()
            ->assertSee('Staf Administrasi')
            ->assertDontSee('Analis Data Senior');

        // 4. Pencarian kata kunci tidak ditemukan
        $this->get(route('vacancies.search', ['q' => 'kata-kunci-tidak-ada-999']))
            ->assertOk()
            ->assertSee('0 lowongan');

        // 5. Filter tunggal (lokasi, tipe kerja, sistem kerja) & kombinasi filter
        $this->get(route('vacancies.search', ['location' => 'Bandung']))
            ->assertOk()
            ->assertSee('Analis Data Senior')
            ->assertDontSee('Staf Administrasi');

        $this->get(route('vacancies.search', [
            'q' => 'data',
            'location' => 'Bandung',
            'employment_type' => EmploymentType::FULL_TIME->value,
            'work_arrangement' => WorkArrangement::HYBRID->value,
        ]))
            ->assertOk()
            ->assertSee('Analis Data Senior')
            ->assertDontSee('Staf Administrasi');

        // 6. Kombinasi filter tanpa hasil -> kosong + link reset
        $this->get(route('vacancies.search', [
            'location' => 'Bandung',
            'employment_type' => EmploymentType::PART_TIME->value,
        ]))
            ->assertOk()
            ->assertSee('0 lowongan')
            ->assertSee('Hapus filter');
    }

    public function test_skm69_matching_follows_skm67_rules_for_complete_partial_empty_and_unpublished(): void
    {
        $employer = User::factory()->employer()->create();
        $vacancy = $this->createPublished($employer, [
            'position' => 'Analis Data',
            'location' => 'Bandung',
            'required_skills' => ['SQL', 'Excel', 'Python'],
            'preferred_skills' => ['Power BI', 'SQL'],
            'experience_requirements' => [['field' => 'Analis Data', 'months' => 12]],
            'education_level' => 'S1',
            'education_field' => 'Sistem Informasi',
        ]);

        $matcher = app(VacancyMatcher::class);

        // Profil sesuai contoh manual SKM-67
        $jobSeeker = User::factory()->jobSeeker()->create();
        $completeProfile = JobSeekerProfileDetail::create([
            'user_id' => $jobSeeker->id,
            'skills' => [['name' => 'Excel'], ['name' => 'SQL'], ['name' => 'Power BI']],
            'experience' => [['position' => 'Analis Data', 'company' => 'PT A']],
            'education' => [['institution' => 'Univ A', 'program' => 'S1 Sistem Informasi']],
        ]);

        $result = $matcher->compare($completeProfile, $vacancy);
        $this->assertNotNull($result);
        $this->assertSame(3, $result['required_skills']['total']);
        $this->assertSame(['SQL', 'Excel'], $result['required_skills']['matched']);
        $this->assertSame(1, $result['preferred_skills']['total']);
        $this->assertSame(['Power BI'], $result['preferred_skills']['matched']);
        $this->assertSame(1, $result['experience_fields']['total']);
        $this->assertSame(['Analis Data'], $result['experience_fields']['matched']);
        $this->assertSame(1, $result['education_field']['total']);
        $this->assertSame(['Sistem Informasi'], $result['education_field']['matched']);

        // Profil dengan sebagian data kosong (hanya ada 1 skill, experience & education kosong)
        $partialProfile = new JobSeekerProfileDetail([
            'skills' => [['name' => 'MySQL']],
            'experience' => [],
            'education' => [],
        ]);
        $partialResult = $matcher->compare($partialProfile, $vacancy);
        $this->assertSame([], $partialResult['required_skills']['matched']);
        $this->assertNull($partialResult['experience_fields']['matched']);
        $this->assertNull($partialResult['education_field']['matched']);

        // Lowongan belum aktif / ditolak -> hasil null
        $rejected = new JobVacancy([
            'position' => 'Analis Data',
            'location' => 'Bandung',
            'required_skills' => ['SQL'],
        ]);
        $rejected->employer_id = $employer->id;
        $rejected->status = JobVacancy::STATUS_REJECTED;
        $rejected->save();

        $this->assertNull($matcher->compare($completeProfile, $rejected));
    }
}
