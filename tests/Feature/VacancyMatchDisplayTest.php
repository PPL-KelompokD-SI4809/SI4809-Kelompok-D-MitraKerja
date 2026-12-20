<?php

namespace Tests\Feature;

use App\Models\JobVacancy;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VacancyMatchDisplayTest extends TestCase
{
    use RefreshDatabase;

    private function vacancy(array $overrides = []): JobVacancy
    {
        return JobVacancy::forceCreate(array_replace([
            'employer_id' => User::factory()->employer()->create()->id,
            'position' => 'Analis Data',
            'location' => 'Bandung',
            'required_skills' => ['SQL', 'Excel', 'Python'],
            'preferred_skills' => ['Power BI', 'SQL'],
            'experience_requirements' => [['field' => 'Analis Data', 'months' => 12]],
            'education_field' => 'Sistem Informasi',
            'status' => JobVacancy::STATUS_APPROVED,
            'verification_decision' => JobVacancy::DECISION_APPROVED,
            'verified_at' => now(),
            'published_at' => now(),
        ], $overrides));
    }

    public function test_manual_example_appears_in_filtered_results_and_vacancy_details(): void
    {
        $seeker = User::factory()->jobSeeker()->create();
        $seeker->jobSeekerProfileDetail()->create([
            'skills' => [['name' => 'Excel'], ['name' => 'sql'], ['name' => 'Power BI']],
            'experience' => [['position' => 'Analis Data']],
            'education' => [['program' => 'S1 Sistem Informasi']],
        ]);
        $vacancy = $this->vacancy();
        $this->vacancy(['position' => 'Analis Jakarta', 'location' => 'Jakarta']);

        $search = route('vacancies.search', ['q' => 'Analis', 'location' => 'Bandung']);
        $this->actingAs($seeker)->get($search)->assertOk()
            ->assertSeeText('2 dari 3 keterampilan wajib tercantum di profilmu')
            ->assertDontSeeText('Analis Jakarta');
        $this->get(route('vacancies.show', $vacancy))->assertOk()
            ->assertSeeText('Kecocokan dengan profilmu')
            ->assertSeeText('2 dari 3 tercantum')
            ->assertSeeText('SQL, Excel')
            ->assertSeeTextInOrder(['Keterampilan tambahan', '1 dari 1 tercantum', 'Power BI', 'Bidang pengalaman', '1 dari 1 tercantum', 'Analis Data', 'Jurusan pendidikan', '1 dari 1 tercantum', 'Sistem Informasi'])
            ->assertSeeText('Keputusan seleksi tetap ditentukan perusahaan.');
    }

    public function test_new_profile_shows_missing_data_while_a_non_matching_profile_shows_zero(): void
    {
        $vacancy = $this->vacancy();
        $detail = route('vacancies.show', $vacancy);
        $search = route('vacancies.search');
        $newSeeker = User::factory()->jobSeeker()->create();
        $otherSeeker = User::factory()->jobSeeker()->create();
        $otherSeeker->jobSeekerProfileDetail()->create(['skills' => [['name' => 'PHP']]]);

        $this->actingAs($newSeeker)->get($search)->assertOk()
            ->assertSeeText('Kecocokan belum dapat dihitung dari profilmu.')
            ->assertDontSeeText('0 dari 3');
        $this->get($detail)->assertOk()
            ->assertSeeText('Belum dapat dibandingkan.')
            ->assertSee(route('jobseeker.profile.edit'), false)
            ->assertDontSeeText('0 dari 3');

        $this->actingAs($otherSeeker)->get($search)->assertOk()
            ->assertSeeText('0 dari 3 keterampilan wajib tercantum di profilmu');
        $this->get($detail)->assertOk()->assertSeeText('0 dari 3 tercantum');
    }

    public function test_personal_matching_is_hidden_from_guests_and_non_job_seekers(): void
    {
        $vacancy = $this->vacancy();
        $search = route('vacancies.search');
        $detail = route('vacancies.show', $vacancy);

        foreach ([$search, $detail] as $url) {
            $this->get($url)->assertOk()
                ->assertDontSeeText('Kecocokan dengan profilmu')
                ->assertDontSeeText('Kecocokan belum dapat dihitung dari profilmu.');
        }

        $this->actingAs(User::factory()->employer()->create());
        foreach ([$search, $detail] as $url) {
            $this->get($url)->assertOk()
                ->assertDontSeeText('Kecocokan dengan profilmu')
                ->assertDontSeeText('Kecocokan belum dapat dihitung dari profilmu.');
        }
    }

    public function test_matching_skips_unpublished_vacancies_and_keeps_position_and_page_size(): void
    {
        $seeker = User::factory()->jobSeeker()->create();
        $seeker->jobSeekerProfileDetail()->create(['skills' => [['name' => 'SQL']]]);
        $published = $this->vacancy();
        $unpublished = $this->vacancy(['position' => 'Analis Lama', 'published_at' => null]);
        $draft = $this->vacancy(['position' => 'Analis Draft', 'status' => JobVacancy::STATUS_DRAFT]);
        $latest = $this->vacancy(['position' => 'Analis Terbaru', 'required_skills' => ['PHP']]);

        $response = $this->actingAs($seeker)->get(route('vacancies.search'))->assertOk()
            ->assertSeeTextInOrder(['Analis Terbaru', '0 dari 1', 'Analis Lama', 'Analis Data', '1 dari 3'])
            ->assertDontSeeText('Analis Draft');
        $this->assertSame(12, $response->viewData('vacancies')->perPage());
        $this->assertSame([$latest->id, $published->id], array_keys($response->viewData('vacancyMatches')));
        $this->get(route('vacancies.show', $unpublished))->assertOk()
            ->assertDontSeeText('Kecocokan dengan profilmu');
        $this->get(route('vacancies.show', $draft))->assertNotFound();
    }
}
