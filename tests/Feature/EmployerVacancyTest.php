<?php

namespace Tests\Feature;

use App\Models\JobVacancy;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class EmployerVacancyTest extends TestCase
{
    use RefreshDatabase;

    public function test_employer_can_reach_own_list_with_drafts_and_submitted_vacancies(): void
    {
        $employer = User::factory()->employer()->create();
        $otherEmployer = User::factory()->employer()->create();
        $this->actingAs($employer);

        $draftId = $this->postJson(route('vacancy.drafts.store'), [
            'position' => 'Draft Administrasi',
            'location' => 'Bandung',
        ])->assertCreated()->json('id');
        $submitted = $this->vacancyFor($employer, 'Pengajuan Analis', 'pending_verification');
        $otherVacancy = $this->vacancyFor($otherEmployer, 'Lowongan Perusahaan Lain', 'approved');

        $index = route('kelola-lowongan.index');
        $this->get(route('dashboard.employer'))
            ->assertOk()
            ->assertSee($index)
            ->assertSee(route('employer.drafts.index'));

        $this->get($index.'?employer_id='.$otherEmployer->id)
            ->assertOk()
            ->assertSeeInOrder(['Pengajuan Analis', 'Menunggu verifikasi', 'Draft Administrasi', 'Bandung'])
            ->assertSee(route('kelola-lowongan.show', $draftId))
            ->assertSee(route('kelola-lowongan.show', $submitted->id))
            ->assertDontSee('Lowongan Perusahaan Lain');

        $this->actingAs($otherEmployer)->get($index)
            ->assertOk()
            ->assertSee('Lowongan Perusahaan Lain')
            ->assertSee(route('kelola-lowongan.show', $otherVacancy->id))
            ->assertDontSee('Draft Administrasi');
    }

    public function test_list_and_detail_show_the_latest_stored_status_without_changing_the_record(): void
    {
        $employer = User::factory()->employer()->create();
        $vacancy = $this->vacancyFor($employer, 'Analis Data');
        $this->actingAs($employer);
        $detail = route('kelola-lowongan.show', $vacancy->id);
        $index = route('kelola-lowongan.index');
        $edit = route('employer.drafts.edit', $vacancy->id);

        $this->get($detail)->assertOk()
            ->assertSee('Analis Data')
            ->assertSee('Mengelola data lokasi kerja.')
            ->assertSee($edit);

        $vacancy->forceFill(['status' => 'approved', 'updated_at' => now()->subDay()])->save();
        $snapshot = $vacancy->fresh()->getRawOriginal();

        $this->get($index)->assertOk()->assertSeeText('Disetujui');
        $this->get($detail)->assertOk()
            ->assertSeeText('Disetujui')
            ->assertDontSee($edit);

        $this->assertSame($snapshot, $vacancy->fresh()->getRawOriginal());

        $vacancy->forceFill(['status' => 'needs_revision'])->save();
        $this->get($detail)->assertOk()->assertSeeText('Perlu perbaikan');

        $vacancy->forceFill(['status' => 'new_status'])->save();
        $this->get($index)->assertOk()->assertSeeText('New Status');
    }

    public function test_list_and_detail_reject_guests_other_roles_and_non_owners(): void
    {
        $owner = User::factory()->employer()->create();
        $vacancy = $this->vacancyFor($owner, 'Lowongan Milik Pemilik', 'approved');
        $index = route('kelola-lowongan.index');
        $detail = route('kelola-lowongan.show', $vacancy->id);

        $this->get($index)->assertRedirect(route('login'));
        $this->get($detail)->assertRedirect(route('login'));

        $this->actingAs(User::factory()->jobSeeker()->create());
        $this->get($index)->assertForbidden();
        $this->get($detail)->assertForbidden();

        $this->actingAs(User::factory()->employer()->create())->get($detail)->assertNotFound();
        $this->actingAs($owner)->get(route('kelola-lowongan.show', 'bukan-id'))->assertNotFound();
        $this->get(route('kelola-lowongan.show', $vacancy->id + 1))->assertNotFound();
    }

    public function test_list_handles_empty_results_and_paginates_in_update_order(): void
    {
        $employer = User::factory()->employer()->create();
        $index = route('kelola-lowongan.index');
        $this->actingAs($employer)->get($index)
            ->assertOk()
            ->assertSeeText('Belum ada lowongan')
            ->assertSee(route('employer.drafts.create'));

        $first = $this->vacancyFor($employer, null);
        foreach (range(1, 10) as $number) {
            $this->vacancyFor($employer, 'Posisi Uji '.$number);
        }
        $first->forceFill(['updated_at' => now()->addMinute()])->save();

        $this->get($index)->assertOk()
            ->assertSeeInOrder(['Lowongan tanpa judul', 'Posisi Uji 10'])
            ->assertSeeText('Lokasi belum diisi')
            ->assertSeeText('Halaman 1 dari 2');
        $this->get($index.'?page=2')->assertOk()
            ->assertSeeText('Posisi Uji 1')
            ->assertDontSeeText('Posisi Uji 10')
            ->assertSeeText('Halaman 2 dari 2');
        $this->get($index.'?page=99')->assertOk()
            ->assertSeeText('Halaman ini kosong')
            ->assertDontSeeText('Belum ada lowongan');
    }

    public function test_database_read_failure_has_a_retry_message_for_list_and_detail(): void
    {
        $employer = User::factory()->employer()->create();
        $vacancy = $this->vacancyFor($employer, 'Analis Data');
        $this->actingAs($employer);
        Schema::rename('job_vacancies', 'unavailable_job_vacancies');

        $this->get(route('kelola-lowongan.index'))
            ->assertStatus(503)
            ->assertSeeText('Daftar lowongan gagal dimuat.')
            ->assertSeeText('Coba lagi')
            ->assertDontSeeText('Belum ada lowongan');
        $this->get(route('kelola-lowongan.show', $vacancy->id))
            ->assertStatus(503)
            ->assertSeeText('Detail lowongan gagal dimuat.')
            ->assertSeeText('Coba lagi');
    }

    private function vacancyFor(User $employer, ?string $position, string $status = 'draft'): JobVacancy
    {
        $vacancy = new JobVacancy([
            'position' => $position,
            'description' => 'Mengelola data lokasi kerja.',
        ]);
        $vacancy->employer_id = $employer->id;
        $vacancy->status = $status;
        $vacancy->save();

        return $vacancy;
    }
}
