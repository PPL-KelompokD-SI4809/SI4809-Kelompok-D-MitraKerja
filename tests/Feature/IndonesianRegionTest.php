<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class IndonesianRegionTest extends TestCase
{
    use RefreshDatabase;

    public function test_job_seeker_can_load_region_suggestions_by_parent_code(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'https://wilayah.id/api/provinces.json' => Http::response(['data' => [['code' => '32', 'name' => 'Jawa Barat']]]),
            'https://wilayah.id/api/regencies/32.json' => Http::response(['data' => [['code' => '32.04', 'name' => 'Kabupaten Bandung ']]]),
            'https://wilayah.id/api/districts/32.04.json' => Http::response(['data' => [['code' => '32.04.04', 'name' => 'Rancaekek']]]),
        ]);

        $this->actingAs(User::factory()->jobSeeker()->create());

        foreach ([[null, 'Jawa Barat'], ['32', 'Kabupaten Bandung'], ['32.04', 'Rancaekek']] as [$parent, $name]) {
            $url = route('jobseeker.profile.regions', ['parent' => $parent]);
            $this->getJson($url)->assertOk()->assertJsonPath('data.0.name', $name);
            $this->getJson($url)->assertOk()->assertJsonPath('data.0.name', $name);
        }

        $this->getJson(route('jobseeker.profile.regions', ['parent' => 'bad']))->assertNotFound();
        Http::assertSentCount(3);
    }

    public function test_failed_and_invalid_region_responses_can_be_retried(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'https://wilayah.id/api/provinces.json' => Http::sequence()
                ->pushStatus(503)
                ->push(['data' => [['code' => '32.04', 'name' => 'Kabupaten Bandung']]])
                ->push(['data' => [['code' => '32', 'name' => 'Jawa Barat']]]),
        ]);

        $this->actingAs(User::factory()->jobSeeker()->create());
        $url = route('jobseeker.profile.regions');

        $this->getJson($url)->assertServiceUnavailable();
        $this->getJson($url)->assertServiceUnavailable();
        $this->getJson($url)->assertOk()->assertJsonPath('data.0.name', 'Jawa Barat');
        Http::assertSentCount(3);
    }
}
