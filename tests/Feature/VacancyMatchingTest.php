<?php

namespace Tests\Feature;

use App\Models\JobVacancy;
use App\Models\User;
use App\Services\VacancyMatcher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VacancyMatchingTest extends TestCase
{
    use RefreshDatabase;

    public function test_saved_profile_and_approved_vacancy_match_the_manual_example_without_additional_queries(): void
    {
        $seeker = User::factory()->jobSeeker()->create();
        $employer = User::factory()->employer()->create();
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($seeker);
        foreach ([
            'skills' => [['name' => 'excel'], ['name' => 'SQL'], ['name' => 'Power BI']],
            'education' => [['school' => 'Universitas Mitra', 'program' => 'S1 Sistem Informasi']],
            'experience' => [['company' => 'PT Mitra', 'position' => 'Analis Data']],
        ] as $section => $items) {
            $this->patchJson(route('jobseeker.profile.section', $section), compact('items'))->assertOk();
        }

        $this->actingAs($employer)->post(route('employer.drafts.store'), [
            'position' => 'Analis Data',
            'description' => 'Menyusun laporan penjualan.',
            'location' => 'Bandung',
            'employment_type' => 'Penuh waktu',
            'work_arrangement' => 'Hybrid',
            'required_skills' => 'SQL, Excel, Python',
            'preferred_skills' => 'Power BI, SQL',
            'experience_requirements' => [['field' => 'Analis Data', 'months' => 12]],
            'education_level' => 'S1',
            'education_field' => 'Sistem Informasi',
            'languages' => 'Bahasa Inggris',
            'language_levels' => ['Mahir'],
        ])->assertSessionHasNoErrors()->assertRedirect();

        $draft = JobVacancy::where('employer_id', $employer->id)->sole();
        $this->post(route('kelola-lowongan.submit', $draft->id))->assertSessionHasNoErrors()->assertRedirect();
        $this->actingAs($admin)->postJson(route('admin.vacancies.approve', $draft->id))->assertOk();

        $vacancy = JobVacancy::published()->findOrFail($draft->id);
        $profile = $seeker->jobSeekerProfileDetail()->sole();
        $matcher = new VacancyMatcher;
        $expected = [
            'required_skills' => ['total' => 3, 'matched' => ['SQL', 'Excel']],
            'preferred_skills' => ['total' => 1, 'matched' => ['Power BI']],
            'experience_fields' => ['total' => 1, 'matched' => ['Analis Data']],
            'education_field' => ['total' => 1, 'matched' => ['Sistem Informasi']],
        ];

        $this->expectsDatabaseQueryCount(0);
        $firstResult = $matcher->compare($profile, $vacancy);
        $this->assertSame($expected, $firstResult);
        $this->assertSame($firstResult, $matcher->compare($profile, $vacancy));
        $this->assertFalse($profile->isDirty());
        $this->assertFalse($vacancy->isDirty());
    }
}
