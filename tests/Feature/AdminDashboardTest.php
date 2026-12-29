<?php

namespace Tests\Feature;

use App\Models\JobVacancy;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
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
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $otherAdmin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        foreach ([['Ditinjau', JobVacancy::STATUS_PENDING_VERIFICATION], ['Rahasia draft', JobVacancy::STATUS_DRAFT], ['Sudah disetujui', JobVacancy::STATUS_APPROVED]] as [$position, $status]) {
            $vacancy = new JobVacancy(['position' => $position]);
            $vacancy->employer_id = $employer->id;
            $vacancy->status = $status;
            $vacancy->verified_by = $status === JobVacancy::STATUS_APPROVED ? $admin->id : null;
            $vacancy->save();
            if ($status === JobVacancy::STATUS_PENDING_VERIFICATION) {
                $pendingId = $vacancy->id;
            }
        }

        (new JobVacancy(['position' => 'Keputusan admin lain']))->forceFill([
            'employer_id' => $employer->id, 'status' => JobVacancy::STATUS_APPROVED, 'verified_by' => $otherAdmin->id,
        ])->save();
        $response = $this->actingAs($admin)->get(route('admin.dashboard'));
        $response->assertOk()->assertViewHas('pendingCount', 1)
            ->assertViewHas('counts', fn ($counts) => $counts->all() === [JobVacancy::STATUS_APPROVED => 1])
            ->assertSee('Ditinjau')->assertDontSee('Rahasia draft')->assertSee(route('admin.vacancies.show', $pendingId), false)->assertSee(route('admin.vacancies.queue'), false);
    }

    public function test_dashboard_reports_database_failure(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        Schema::drop('job_vacancies');
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertStatus(503)->assertSee('Ringkasan pengajuan gagal dimuat')->assertSee('Coba lagi');
    }

    public function test_reviewed_submissions_have_statuses_and_are_only_available_to_admins(): void
    {
        $employer = User::factory()->employer()->create();
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $listUrl = route('admin.vacancies.submissions');
        $this->get($listUrl)->assertRedirect(route('login'));
        $this->actingAs($employer)->get($listUrl)->assertForbidden();
        $this->actingAs($admin)->get($listUrl)->assertOk()->assertSee('Belum ada pengajuan yang ditinjau');

        $vacancies = [];
        foreach ([
            JobVacancy::STATUS_APPROVED => 'Posisi A',
            JobVacancy::STATUS_NEEDS_REVISION => 'Posisi B',
            JobVacancy::STATUS_REJECTED => 'Posisi C',
            JobVacancy::STATUS_PENDING_VERIFICATION => 'Posisi dalam antrean',
            JobVacancy::STATUS_DRAFT => 'Posisi draft',
        ] as $status => $position) {
            $vacancy = new JobVacancy(['position' => $position]);
            $vacancy->forceFill(['employer_id' => $employer->id, 'status' => $status])->save();
            $vacancies[$status] = $vacancy;
        }
        $detail = route('admin.vacancies.show', ['id' => $vacancies[JobVacancy::STATUS_APPROVED]->id, 'from' => 'submissions']);

        $response = $this->get($listUrl)->assertOk()
            ->assertSee('Daftar Pengajuan')
            ->assertSee('Posisi A')->assertSee('Disetujui')
            ->assertSee('Posisi B')->assertSee('Perlu perbaikan')
            ->assertSee('Posisi C')->assertSee('Ditolak')
            ->assertDontSee('Posisi dalam antrean')->assertDontSee('Posisi draft')
            ->assertSee($detail, false)
            ->assertDontSee('data-nav-section="tentang-kami"', false);
        $this->assertMatchesRegularExpression(
            '~href="'.preg_quote($listUrl, '~').'"\s+aria-current="page"~',
            $response->getContent(),
        );
        $this->get($detail)->assertOk()->assertSee('Kembali ke daftar pengajuan')->assertSee($listUrl, false);
        $this->get(route('admin.vacancies.queue'))->assertOk()
            ->assertSee('Kembali ke Beranda')->assertSee('Posisi dalam antrean')->assertDontSee('Posisi A');
    }

    public function test_shared_submissions_can_be_filtered_by_company_and_current_admin(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $otherAdmin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $companies = [];
        foreach (['PT Reka Digital', 'CV Revisi Utama'] as $name) {
            $owner = User::factory()->employer()->create();
            $owner->companyProfile()->forceCreate(['company_name' => $name, 'industry' => 'Teknologi', 'address' => 'Bandung']);
            $companies[] = $owner;
        }

        $mine = new JobVacancy(['position' => 'Posisi dari saya']);
        $mine->forceFill(['employer_id' => $companies[0]->id, 'status' => JobVacancy::STATUS_APPROVED])->save();
        $mine->verificationDecisions()->create([
            'admin_id' => $admin->id, 'decision' => JobVacancy::STATUS_APPROVED, 'decided_at' => now(),
        ]);
        $other = new JobVacancy(['position' => 'Posisi admin lain']);
        $other->forceFill([
            'employer_id' => $companies[1]->id, 'status' => JobVacancy::STATUS_NEEDS_REVISION,
            'reviewed_by' => $otherAdmin->id, 'reviewed_at' => now(),
        ])->save();

        $this->actingAs($admin)->get(route('admin.vacancies.submissions'))->assertOk()
            ->assertSee('Posisi dari saya')->assertSee($admin->email)
            ->assertSee('Posisi admin lain')->assertSee($otherAdmin->email);
        $this->get(route('admin.vacancies.submissions', ['reviewer' => 'me', 'company' => 'reka digital']))
            ->assertOk()->assertSee('Posisi dari saya')->assertDontSee('Posisi admin lain');
        $this->get(route('admin.vacancies.submissions', ['company' => 'revisi']))
            ->assertOk()->assertSee('Posisi admin lain')->assertDontSee('Posisi dari saya');
        $this->get(route('admin.vacancies.submissions', ['company' => '%']))
            ->assertOk()->assertSee('Tidak ada pengajuan yang cocok');
        $this->actingAs($otherAdmin)->get(route('admin.vacancies.submissions', ['reviewer' => 'me']))
            ->assertOk()->assertSee('Posisi admin lain')->assertDontSee('Posisi dari saya');
    }

    public function test_reviewed_submissions_filter_by_decision_date_in_wib_and_status(): void
    {
        $this->travelTo(Carbon::parse('2026-12-29 02:00:00', 'UTC'));
        $employer = User::factory()->employer()->create();
        $this->actingAs(User::factory()->create(['role' => User::ROLE_ADMIN]));

        foreach ([
            ['Disetujui tepat tengah malam', JobVacancy::STATUS_APPROVED, '2026-12-28 17:00:00', null, '2026-12-29 00:00:00'],
            ['Disetujui kemarin', JobVacancy::STATUS_APPROVED, '2026-12-28 16:59:59', null, '2026-12-29 01:00:00'],
            ['Ditolak hari ini', JobVacancy::STATUS_REJECTED, null, '2026-12-29 01:30:00', '2026-12-29 01:30:00'],
            ['Perbaikan awal bulan', JobVacancy::STATUS_NEEDS_REVISION, null, '2026-12-10 03:00:00', '2026-12-10 03:00:00'],
            ['Arsip tanpa waktu keputusan', JobVacancy::STATUS_APPROVED, null, null, '2026-11-15 09:00:00'],
        ] as [$position, $status, $verifiedAt, $reviewedAt, $updatedAt]) {
            $vacancy = new JobVacancy(['position' => $position]);
            $vacancy->forceFill([
                'employer_id' => $employer->id,
                'status' => $status,
                'verified_at' => $verifiedAt,
                'reviewed_at' => $reviewedAt,
                'updated_at' => $updatedAt,
            ])->save();
        }

        $filters = ['status' => JobVacancy::STATUS_APPROVED, 'period' => 'today'];
        $listUrl = route('admin.vacancies.submissions', $filters);
        $id = JobVacancy::where('position', 'Disetujui tepat tengah malam')->sole()->id;
        $detailUrl = route('admin.vacancies.show', ['id' => $id, 'from' => 'submissions', ...$filters]);

        $this->get($listUrl)->assertOk()
            ->assertSee('Disetujui tepat tengah malam')->assertSee('00:00 WIB')
            ->assertDontSee('Disetujui kemarin')->assertDontSee('Ditolak hari ini')
            ->assertSee(e($detailUrl), false);
        $this->get($detailUrl)->assertOk()->assertSee(e($listUrl), false)->assertSee('Kembali ke daftar pengajuan');
        $this->get(route('admin.vacancies.submissions', ['period' => 'last_7']))->assertOk()
            ->assertSeeInOrder(['Ditolak hari ini', 'Disetujui tepat tengah malam', 'Disetujui kemarin'])
            ->assertDontSee('Perbaikan awal bulan');
        $this->get(route('admin.vacancies.submissions', ['period' => 'last_30']))->assertOk()
            ->assertSee('Perbaikan awal bulan')->assertDontSee('Arsip tanpa waktu keputusan');
        $this->get(route('admin.vacancies.submissions', ['period' => 'today', 'status' => JobVacancy::STATUS_NEEDS_REVISION]))
            ->assertOk()->assertSee('Tidak ada pengajuan yang cocok')->assertSee('Reset filter');
        $this->get(route('admin.vacancies.submissions', ['period' => ['tidak-valid'], 'status' => JobVacancy::STATUS_DRAFT]))
            ->assertOk()->assertSee('Arsip tanpa waktu keputusan')->assertDontSee('Reset filter');
    }
}
