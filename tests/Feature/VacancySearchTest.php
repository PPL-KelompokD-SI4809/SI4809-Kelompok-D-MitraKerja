<?php

namespace Tests\Feature;

use App\Models\JobVacancy;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class VacancySearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_search_finds_approved_vacancies_only_and_matches_company_and_description(): void
    {
        $employer = User::factory()->create(['role' => 'employer']);
        $employer->companyProfile()->forceCreate(['company_name' => 'PT Pelangi Digital', 'industry' => 'Teknologi', 'address' => 'Bandung']);

        foreach ([['Analis Data', 'Mengelola laporan', 'approved'], ['IT Support', 'Menangani jaringan', 'approved'], ['Draft Data', 'Rahasia', 'draft'], ['Data Menunggu', 'Rahasia', 'pending_verification'], ['Data Ditolak', 'Rahasia', 'rejected']] as [$position, $description, $status]) {
            $vacancy = new JobVacancy(compact('position', 'description') + ['location' => 'Bandung']);
            $vacancy->employer_id = $employer->id;
            $vacancy->status = $status;
            if ($status === JobVacancy::STATUS_APPROVED) {
                $vacancy->verification_decision = JobVacancy::DECISION_APPROVED;
                $vacancy->verified_at = now();
                $vacancy->published_at = now();
            }
            $vacancy->save();
        }

        $this->get(route('vacancies.search', ['q' => 'DATA']))->assertOk()->assertSee('Analis Data')->assertDontSee('Draft Data')->assertDontSee('Data Menunggu')->assertDontSee('Data Ditolak')->assertDontSee('IT Support');
        $this->get(route('vacancies.search', ['q' => 'pelangi']))->assertOk()->assertSee('Analis Data')->assertSee('IT Support');
        $this->get(route('vacancies.search', ['q' => 'jaringan']))->assertOk()->assertSee('IT Support')->assertDontSee('Analis Data');
        $this->get(route('vacancies.search', ['q' => '%']))->assertOk()->assertSee('Tidak ada lowongan yang cocok')->assertDontSee('Analis Data');
        $this->get(route('vacancies.search', ['q' => '']))->assertOk()->assertSee('Analis Data')->assertSee('IT Support')->assertDontSee('Draft Data');
        $this->get(route('vacancies.search', ['q' => ['invalid']]))->assertSessionHasErrors('q');
    }

    public function test_database_read_failure_preserves_filter_context_and_returns_service_unavailable(): void
    {
        Schema::rename('job_vacancies', 'unavailable_job_vacancies');

        $this->get(route('vacancies.search', ['q' => 'Analis', 'location' => 'Bandung']))
            ->assertStatus(503)
            ->assertViewIs('vacancies.search')
            ->assertViewHas('keyword', 'Analis')
            ->assertViewHas('filters', fn (array $filters) => $filters['location'] === 'Bandung')
            ->assertViewHas('hasFilters', true)
            ->assertViewHas('loadFailed', true);

        $this->get(route('vacancies.show', 1))
            ->assertStatus(503)
            ->assertViewIs('vacancies.unavailable');
    }

    public function test_home_search_points_to_real_search(): void
    {
        $this->get(route('home'))->assertOk()->assertSee('action="'.route('vacancies.search').'"', false);
    }
}
