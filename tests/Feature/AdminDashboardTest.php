<?php

namespace Tests\Feature;

use App\Models\JobVacancy;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_is_restricted_to_admins(): void
    {
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
        foreach ([User::ROLE_EMPLOYER, User::ROLE_JOB_SEEKER] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]))->get(route('admin.dashboard'))->assertForbidden();
        }
        $this->actingAs(User::factory()->create(['role' => User::ROLE_ADMIN]))
            ->get(route('admin.dashboard'))->assertOk()->assertSee('Belum ada pengajuan untuk ditinjau');
    }

    public function test_dashboard_counts_only_submitted_statuses_and_links_to_pending_detail(): void
    {
        $employer = User::factory()->create(['role' => User::ROLE_EMPLOYER]);
        foreach ([['Ditinjau', JobVacancy::STATUS_PENDING_VERIFICATION], ['Rahasia draft', JobVacancy::STATUS_DRAFT], ['Sudah disetujui', JobVacancy::STATUS_APPROVED]] as [$position, $status]) {
            $vacancy = new JobVacancy(['position' => $position]);
            $vacancy->employer_id = $employer->id;
            $vacancy->status = $status;
            $vacancy->save();
            if ($status === JobVacancy::STATUS_PENDING_VERIFICATION) {
                $pendingId = $vacancy->id;
            }
        }

        $response = $this->actingAs(User::factory()->create(['role' => User::ROLE_ADMIN]))->get(route('admin.dashboard'));
        $response->assertOk()->assertViewHas('counts', fn ($counts) => $counts->get(JobVacancy::STATUS_PENDING_VERIFICATION) == 1 && $counts->get(JobVacancy::STATUS_APPROVED) == 1 && ! $counts->has(JobVacancy::STATUS_DRAFT))
            ->assertSee('Ditinjau')->assertDontSee('Rahasia draft')->assertSee(route('admin.vacancies.show', $pendingId), false)->assertSee(route('admin.vacancies.queue'), false);
    }

    public function test_dashboard_reports_database_failure(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        Schema::drop('job_vacancies');
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertStatus(503)->assertSee('Ringkasan pengajuan gagal dimuat')->assertSee('Coba lagi');
    }
}
