<?php

namespace Tests\Feature;

use App\Models\JobVacancy;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminVacancyQueueTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_admin_can_view_queue(): void
    {
        $this->get(route('admin.vacancies.queue'))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create(['role' => 'employer']))->get(route('admin.vacancies.queue'))->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => 'job_seeker']))->get(route('admin.vacancies.queue'))->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => 'admin']))->get(route('admin.vacancies.queue'))->assertOk()->assertSee('Belum ada pengajuan');
    }

    public function test_queue_only_shows_pending_vacancies_with_company_names(): void
    {
        $employer = User::factory()->create(['role' => 'employer', 'name' => 'Akun Perusahaan']);
        $employer->companyProfile()->forceCreate(['company_name' => 'PT Contoh', 'industry' => 'Teknologi', 'address' => 'Bandung']);

        foreach ([['Analis Data', JobVacancy::STATUS_PENDING_VERIFICATION], ['Draft Rahasia', 'draft'], ['Lowongan Disetujui', 'approved']] as [$position, $status]) {
            $vacancy = new JobVacancy(['position' => $position, 'location' => 'Bandung']);
            $vacancy->employer_id = $employer->id;
            $vacancy->status = $status;
            $vacancy->save();
        }

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->get(route('admin.vacancies.queue'))->assertOk()
            ->assertSee('Analis Data')->assertSee('PT Contoh')->assertSee('1 lowongan')
            ->assertDontSee('Draft Rahasia')->assertDontSee('Lowongan Disetujui');
    }
}
