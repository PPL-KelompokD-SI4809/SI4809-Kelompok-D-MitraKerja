<?php

namespace Tests\Feature;

use App\Enums\EmploymentType;
use App\Enums\WorkArrangement;
use App\Models\JobVacancy;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AdminVacancyQueueTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_admin_can_view_queue(): void
    {
        $this->get(route('admin.vacancies.queue'))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create(['role' => User::ROLE_EMPLOYER]))->get(route('admin.vacancies.queue'))->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => User::ROLE_JOB_SEEKER]))->get(route('admin.vacancies.queue'))->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => User::ROLE_ADMIN]))->get(route('admin.vacancies.queue'))->assertOk()->assertSee('Belum ada pengajuan');
    }

    public function test_queue_only_shows_pending_vacancies_with_company_names(): void
    {
        $employer = User::factory()->create(['role' => User::ROLE_EMPLOYER, 'name' => 'Akun Perusahaan']);
        $employer->companyProfile()->forceCreate(['company_name' => 'PT Contoh', 'industry' => 'Teknologi', 'address' => 'Bandung']);

        foreach ([
            ['Analis Data', JobVacancy::STATUS_PENDING_VERIFICATION],
            ['Draft Rahasia', 'draft'],
            ['Lowongan Disetujui', 'approved'],
            ['Lowongan Ditolak', 'rejected'],
            ['Lowongan Revisi', 'needs_revision'],
        ] as [$position, $status]) {
            $vacancy = new JobVacancy([
                'position' => $position,
                'location' => 'Bandung',
                'employment_type' => EmploymentType::FULL_TIME->value,
                'work_arrangement' => WorkArrangement::HYBRID->value,
            ]);
            $vacancy->employer_id = $employer->id;
            $vacancy->status = $status;
            $vacancy->save();
        }

        $this->actingAs(User::factory()->create(['role' => User::ROLE_ADMIN]))
            ->get(route('admin.vacancies.queue'))->assertOk()
            ->assertSee('Analis Data')
            ->assertSee('PT Contoh')
            ->assertSee('Bandung')
            ->assertSee('Penuh waktu · Hybrid')
            ->assertSee('Menunggu verifikasi')
            ->assertSee('1 lowongan')
            ->assertDontSee('Draft Rahasia')
            ->assertDontSee('Lowongan Disetujui')
            ->assertDontSee('Lowongan Ditolak')
            ->assertDontSee('Lowongan Revisi');
    }

    public function test_queue_orders_oldest_pending_submissions_first_and_handles_company_fallback(): void
    {
        $this->travelTo(Carbon::parse('2026-12-29 03:00:00', 'UTC'));
        $employerWithoutProfile = User::factory()->create([
            'role' => User::ROLE_EMPLOYER,
            'name' => 'CV Fallback Mandiri',
        ]);

        $older = new JobVacancy(['position' => 'Pengajuan Lama', 'location' => 'Jakarta']);
        $older->employer_id = $employerWithoutProfile->id;
        $older->status = JobVacancy::STATUS_PENDING_VERIFICATION;
        $older->updated_at = now()->subDays(2);
        $older->save();

        $newer = new JobVacancy(['position' => 'Pengajuan Baru', 'location' => 'Surabaya']);
        $newer->employer_id = $employerWithoutProfile->id;
        $newer->status = JobVacancy::STATUS_PENDING_VERIFICATION;
        $newer->updated_at = now()->subHour();
        $newer->save();

        $this->actingAs(User::factory()->create(['role' => User::ROLE_ADMIN]))
            ->get(route('admin.vacancies.queue'))
            ->assertOk()
            ->assertSee('2 lowongan')
            ->assertSee('CV Fallback Mandiri')
            ->assertSeeInOrder(['Pengajuan Lama', 'Pengajuan Baru']);

        $this->get(route('admin.vacancies.queue', ['order' => 'newest']))
            ->assertOk()->assertSeeInOrder(['Pengajuan Baru', 'Pengajuan Lama']);
        $this->get(route('admin.vacancies.queue', ['period' => 'today', 'company' => 'Abaikan']))
            ->assertOk()->assertSee('Pengajuan Baru')->assertDontSee('Pengajuan Lama')
            ->assertDontSee('name="company"', false);
    }

    public function test_queue_handles_out_of_range_pagination_and_database_load_errors(): void
    {
        $employer = User::factory()->create(['role' => User::ROLE_EMPLOYER]);
        $vacancy = new JobVacancy(['position' => 'Staff IT', 'location' => 'Yogyakarta']);
        $vacancy->employer_id = $employer->id;
        $vacancy->status = JobVacancy::STATUS_PENDING_VERIFICATION;
        $vacancy->save();

        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        // Halaman melebihi total data ditangani dengan pesan ramah
        $this->actingAs($admin)
            ->get(route('admin.vacancies.queue', ['page' => 99]))
            ->assertOk()
            ->assertSee('Halaman ini kosong')
            ->assertSee('Kembali ke halaman pertama');

        // Error pemuatan database ditangani dengan status 503 dan pesan jelas
        Schema::drop('job_vacancies');

        $this->actingAs($admin)
            ->get(route('admin.vacancies.queue'))
            ->assertStatus(503)
            ->assertSee('Antrean pengajuan gagal dimuat.')
            ->assertSee('Coba lagi');

        $this->actingAs($admin)
            ->getJson(route('admin.vacancies.queue'))
            ->assertStatus(503)
            ->assertJson(['message' => 'Antrean pengajuan gagal dimuat.']);
    }

    public function test_queue_renders_detail_link_when_admin_detail_route_is_available(): void
    {
        Route::get('/dashboard/admin/antrean-lowongan/{id}', fn (int $id) => 'detail-'.$id)
            ->name('admin.vacancies.show');
        app('router')->getRoutes()->refreshNameLookups();

        $employer = User::factory()->create(['role' => User::ROLE_EMPLOYER]);
        $vacancy = new JobVacancy(['position' => 'Analis Sistem', 'location' => 'Bandung']);
        $vacancy->employer_id = $employer->id;
        $vacancy->status = JobVacancy::STATUS_PENDING_VERIFICATION;
        $vacancy->save();

        $this->actingAs(User::factory()->create(['role' => User::ROLE_ADMIN]))
            ->get(route('admin.vacancies.queue'))
            ->assertOk()
            ->assertSee(route('admin.vacancies.show', $vacancy->id), false)
            ->assertSee('Lihat detail');
    }
}
