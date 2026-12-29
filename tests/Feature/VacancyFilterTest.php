<?php

namespace Tests\Feature;

use App\Enums\EmploymentType;
use App\Enums\WorkArrangement;
use App\Models\JobVacancy;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VacancyFilterTest extends TestCase
{
    use RefreshDatabase;

    private User $employer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->employer = User::factory()->employer()->create();
    }

    private function vacancy(string $position, array $overrides = []): JobVacancy
    {
        return JobVacancy::forceCreate(array_replace([
            'employer_id' => $this->employer->id,
            'position' => $position,
            'location' => 'Kota Bandung',
            'employment_type' => EmploymentType::FULL_TIME->value,
            'work_arrangement' => WorkArrangement::HYBRID->value,
            'status' => JobVacancy::STATUS_APPROVED,
            'verification_decision' => JobVacancy::DECISION_APPROVED,
            'verified_at' => now(),
            'published_at' => now(),
        ], $overrides));
    }

    public function test_location_matches_partial_text_and_suggests_only_distinct_active_locations(): void
    {
        $this->vacancy('Analis');
        $this->vacancy('Akuntan');
        $this->vacancy('Staf', ['location' => 'Bekasi']);
        foreach (['draft', 'pending_verification', 'needs_revision', 'rejected'] as $status) {
            $this->vacancy('Internal', ['status' => $status, 'location' => 'Bandung Rahasia']);
        }

        $this->get(route('vacancies.search', ['location' => '  bAnDuNg  ']))
            ->assertOk()->assertSeeText('Analis')->assertSeeText('Akuntan')
            ->assertDontSeeText('Staf')->assertDontSeeText('Internal')->assertDontSee('Bandung Rahasia')
            ->assertViewHas('locations', fn ($options) => $options->all() === ['Bekasi', 'Kota Bandung']);
    }

    public function test_work_types_can_be_filtered_separately_without_inference_from_titles(): void
    {
        $this->vacancy('Desainer', ['employment_type' => 'Freelance']);
        $this->vacancy('Programmer', ['work_arrangement' => 'Remote']);
        $this->vacancy('Freelance Remote Lama', ['employment_type' => null, 'work_arrangement' => null]);

        $this->get(route('vacancies.search', ['employment_type' => 'Freelance']))
            ->assertOk()->assertSeeText('Desainer')->assertDontSeeText('Programmer')->assertDontSeeText('Freelance Remote Lama');
        $this->get(route('vacancies.search', ['work_arrangement' => 'Remote']))
            ->assertOk()->assertSeeText('Programmer')->assertDontSeeText('Desainer')->assertDontSeeText('Freelance Remote Lama');
        $this->get(route('vacancies.search', ['location' => '', 'employment_type' => '', 'work_arrangement' => '']))
            ->assertOk()->assertSeeText('3 lowongan')->assertSeeText('Freelance Remote Lama')->assertDontSeeText('Hapus filter');
    }

    public function test_combined_filters_narrow_company_search_and_reset_keeps_keyword(): void
    {
        $this->employer->companyProfile()->forceCreate(['company_name' => 'PT Pelangi', 'industry' => 'Teknologi', 'address' => 'Depok']);
        $this->vacancy('Analis Data');
        $this->vacancy('Staf Penjualan', ['location' => 'Bogor']);
        $this->vacancy('Desainer Web', ['employment_type' => 'Magang']);
        $this->vacancy('Teknisi', ['work_arrangement' => 'On-site']);
        $this->vacancy('Akuntan', ['employer_id' => User::factory()->employer()->create()->id]);

        $filters = ['q' => 'pelangi', 'location' => 'Bandung', 'employment_type' => 'Penuh waktu', 'work_arrangement' => 'Hybrid'];
        $this->get(route('vacancies.search', $filters))
            ->assertOk()->assertSeeText('1 lowongan')->assertSeeText('Analis Data')
            ->assertSee('value="Bandung"', false)->assertSee('value="Penuh waktu" selected', false)
            ->assertSee('value="Hybrid" selected', false)->assertSeeText('Hapus filter')
            ->assertSee('href="'.route('vacancies.search', ['q' => 'pelangi']).'"', false);
    }

    public function test_location_wildcards_are_literal_and_empty_results_offer_reset(): void
    {
        $this->vacancy('Staf Gudang');
        $this->vacancy('Operator', ['location' => 'Blok A_50%!']);
        $this->get(route('vacancies.search', ['location' => '_50%!']))
            ->assertOk()->assertSeeText('Operator')->assertDontSeeText('Staf Gudang');
        $this->get(route('vacancies.search', ['location' => 'Bandung', 'employment_type' => 'Magang']))
            ->assertOk()->assertSeeText('Tidak ada lowongan yang cocok')->assertSeeText('Hapus filter')
            ->assertSee('href="'.route('vacancies.search').'"', false);
    }

    public function test_pagination_keeps_all_filters_and_applies_them_before_counting(): void
    {
        for ($i = 1; $i <= 13; $i++) {
            $this->vacancy("Analis nomor $i");
        }
        $this->vacancy('Analis Jakarta', ['location' => 'Jakarta']);
        $filters = ['q' => 'Analis', 'location' => 'Bandung', 'employment_type' => 'Penuh waktu', 'work_arrangement' => 'Hybrid'];
        $firstPage = $this->get(route('vacancies.search', $filters))->assertOk()
            ->assertSeeText('Menampilkan 1–12 dari 13 lowongan')
            ->assertSee('aria-current="page" aria-label="Halaman 1"', false)
            ->assertDontSeeText('Analis Jakarta');
        $page = $firstPage->viewData('vacancies');
        parse_str(parse_url($page->nextPageUrl(), PHP_URL_QUERY), $query);
        $this->assertEquals($filters + ['page' => '2'], $query);
        $firstPage->assertSee('href="'.e($page->nextPageUrl()).'" rel="next"', false);
        $this->get($page->nextPageUrl())->assertOk()
            ->assertSeeText('Menampilkan 13 dari 13 lowongan')
            ->assertSee('aria-current="page" aria-label="Halaman 2"', false)
            ->assertSeeText('Analis nomor 1')->assertDontSeeText('Analis Jakarta');
    }

    public function test_job_seeker_list_uses_the_same_filters_without_changing_publication_rules(): void
    {
        $published = $this->vacancy('Analis Satu', ['verification_decision' => 'approved', 'verified_at' => now(), 'published_at' => now()]);
        $active = $this->vacancy('Analis Dua', [
            'verification_decision' => null,
            'verified_at' => null,
            'published_at' => null,
        ]);
        $this->vacancy('Analis Tiga', ['location' => 'Malang', 'verification_decision' => 'approved', 'verified_at' => now(), 'published_at' => now()]);
        $this->vacancy('Analis Empat', ['employment_type' => 'Magang']);
        $this->vacancy('Analis Lima', ['work_arrangement' => 'Remote']);
        $this->vacancy('Operator');
        $this->vacancy('Analis Draft', ['status' => 'draft']);

        $filters = ['q' => 'Analis', 'location' => 'Bandung', 'employment_type' => 'Penuh waktu', 'work_arrangement' => 'Hybrid'];
        $this->actingAs(User::factory()->jobSeeker()->create())
            ->getJson(route('lowongan.index', $filters))->assertOk()
            ->assertJsonCount(2, 'data')->assertJsonPath('data.0.id', $active->id)->assertJsonPath('data.1.id', $published->id)
            ->assertJsonCount(1, 'vacancies')->assertJsonPath('vacancies.0.id', $published->id);
    }

    public function test_invalid_filters_are_rejected_on_both_endpoints(): void
    {
        $filters = ['location' => str_repeat('a', 256), 'employment_type' => 'Full Time', 'work_arrangement' => ['Shift']];
        $this->get(route('vacancies.search', $filters))
            ->assertRedirect(route('vacancies.search'))->assertSessionHasErrors(array_keys($filters));
        $this->get(route('vacancies.search'))->assertOk()->assertSeeText('Kolom lokasi maksimal 255 karakter.');
        $this->actingAs(User::factory()->jobSeeker()->create())
            ->getJson(route('lowongan.index', $filters))->assertUnprocessable()->assertJsonValidationErrors(array_keys($filters));
    }

    public function test_job_seeker_can_apply_from_filtered_results(): void
    {
        $vacancy = $this->vacancy('Analis Bandung');
        $this->vacancy('Analis Jakarta', ['location' => 'Jakarta']);
        $filters = ['q' => 'Analis', 'location' => 'Bandung', 'employment_type' => 'Penuh waktu'];
        $searchUrl = route('vacancies.search', $filters);
        $jobSeeker = User::factory()->jobSeeker()->create();

        $this->actingAs($jobSeeker)->get($searchUrl)
            ->assertOk()
            ->assertSeeText('Analis Bandung')
            ->assertDontSeeText('Analis Jakarta')
            ->assertSee(route('vacancies.show', $vacancy->id), false)
            ->assertSeeText('Lamar Sekarang');

        $this->from($searchUrl)->post(route('jobseeker.vacancies.apply', $vacancy->id))
            ->assertRedirect($searchUrl)
            ->assertSessionHasNoErrors();

        $this->get($searchUrl)
            ->assertOk()
            ->assertSeeText('Sudah Dilamar')
            ->assertSee('value="Bandung"', false)
            ->assertDontSeeText('Analis Jakarta');
    }
}
