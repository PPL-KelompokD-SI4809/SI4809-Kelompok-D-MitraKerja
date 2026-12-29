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

    public function test_employer_sees_verification_status_guidance_and_admin_note_when_available(): void
    {
        $employer = User::factory()->employer()->create();
        $needsRevision = $this->vacancyFor(
            $employer,
            'Staff Administrasi',
            JobVacancy::STATUS_NEEDS_REVISION,
            'Mohon lengkapi deskripsi tugas dan rentang gaji.'
        );
        $pending = $this->vacancyFor(
            $employer,
            'Analis Keuangan',
            JobVacancy::STATUS_PENDING_VERIFICATION
        );
        $rejected = $this->vacancyFor(
            $employer,
            'Kurir Operasional',
            JobVacancy::STATUS_REJECTED,
            'Lowongan tidak memenuhi ketentuan penempatan.'
        );
        $approved = $this->vacancyFor(
            $employer,
            'Software Engineer',
            JobVacancy::STATUS_APPROVED,
            'Disetujui untuk tayang.'
        );
        $unpublished = $this->vacancyFor($employer, 'Pengajuan lama', JobVacancy::STATUS_APPROVED);
        $unpublished->forceFill(['published_at' => null])->save();

        $this->actingAs($employer);

        $this->get(route('kelola-lowongan.index'))
            ->assertOk()
            ->assertSeeText('Perlu perbaikan')
            ->assertSeeText('Mohon lengkapi deskripsi tugas dan rentang gaji.')
            ->assertSeeText('Ditolak')
            ->assertSeeText('Lowongan tidak memenuhi ketentuan penempatan.')
            ->assertSeeText('Disetujui')
            ->assertSeeText('Disetujui untuk tayang.')
            ->assertSee(route('employer.vacancies.applications', $approved->id), false)
            ->assertDontSee(route('employer.vacancies.applications', $pending->id), false)
            ->assertDontSee(route('employer.vacancies.applications', $rejected->id), false)
            ->assertDontSee(route('employer.vacancies.applications', $unpublished->id), false);

        $this->get(route('kelola-lowongan.show', $needsRevision->id))
            ->assertOk()
            ->assertSeeText('Pengajuan perlu perbaikan')
            ->assertSeeText('Mohon lengkapi deskripsi tugas dan rentang gaji.');

        $this->get(route('kelola-lowongan.show', $pending->id))
            ->assertOk()
            ->assertSeeText('Status pengajuan: Menunggu verifikasi')
            ->assertSeeText('Menunggu admin memeriksa pengajuan.')
            ->assertDontSeeText('Lihat kandidat')
            ->assertDontSeeText('Catatan dari admin:');

        $this->get(route('kelola-lowongan.show', $rejected->id))
            ->assertOk()
            ->assertSeeText('Pengajuan lowongan ditolak')
            ->assertSeeText('Lowongan tidak memenuhi ketentuan penempatan.')
            ->assertSeeText('Buat lowongan baru')
            ->assertSee(route('employer.drafts.create'), false)
            ->assertDontSeeText('Lihat kandidat');

        $this->get(route('kelola-lowongan.show', $approved->id))
            ->assertOk()
            ->assertSeeText('Status pengajuan: Disetujui')
            ->assertSeeText('Disetujui untuk tayang.')
            ->assertSeeText('Lihat kandidat');

        $this->get(route('kelola-lowongan.show', $unpublished->id))
            ->assertOk()
            ->assertDontSeeText('Lihat kandidat');
    }

    public function test_employer_cannot_access_other_company_notes_or_modify_admin_decision(): void
    {
        $owner = User::factory()->employer()->create();
        $otherEmployer = User::factory()->employer()->create();
        $otherVacancy = $this->vacancyFor(
            $otherEmployer,
            'Manajer Proyek',
            JobVacancy::STATUS_REJECTED,
            'Catatan rahasia perusahaan lain.'
        );

        $this->actingAs($owner);

        $this->get(route('kelola-lowongan.index'))
            ->assertOk()
            ->assertDontSeeText('Catatan rahasia perusahaan lain.');

        $this->get(route('kelola-lowongan.show', $otherVacancy->id))
            ->assertNotFound();

        $ownVacancy = $this->vacancyFor(
            $owner,
            'Operator Gudang',
            JobVacancy::STATUS_REJECTED,
            'Alasan penolakan resmi Admin.'
        );

        $ownVacancy->fill([
            'status' => JobVacancy::STATUS_APPROVED,
            'decision_note' => 'Diubah oleh perusahaan',
        ]);
        $ownVacancy->save();

        $this->assertSame(JobVacancy::STATUS_REJECTED, $ownVacancy->fresh()->status);
        $this->assertSame('Alasan penolakan resmi Admin.', $ownVacancy->fresh()->decision_note);
    }

    public function test_unapproved_vacancies_are_excluded_from_active_vacancies_endpoint(): void
    {
        $employer = User::factory()->employer()->create();
        $jobSeeker = User::factory()->jobSeeker()->create();

        $this->vacancyFor($employer, 'Lowongan Draft', JobVacancy::STATUS_DRAFT);
        $this->vacancyFor($employer, 'Lowongan Menunggu', JobVacancy::STATUS_PENDING_VERIFICATION);
        $this->vacancyFor($employer, 'Lowongan Perbaikan', JobVacancy::STATUS_NEEDS_REVISION, 'Perbaiki deskripsi.');
        $this->vacancyFor($employer, 'Lowongan Ditolak', JobVacancy::STATUS_REJECTED, 'Tidak sesuai.');
        $approved = $this->vacancyFor($employer, 'Lowongan Aktif Disetujui', JobVacancy::STATUS_APPROVED, 'Sudah layak tayang.');

        $response = $this->actingAs($jobSeeker)
            ->getJson(route('lowongan.index'))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $approved->id)
            ->assertJsonPath('data.0.position', 'Lowongan Aktif Disetujui')
            ->assertJsonPath('data.0.status', JobVacancy::STATUS_APPROVED);

        $response->assertJsonMissing(['position' => 'Lowongan Draft'])
            ->assertJsonMissing(['position' => 'Lowongan Menunggu'])
            ->assertJsonMissing(['position' => 'Lowongan Perbaikan'])
            ->assertJsonMissing(['position' => 'Lowongan Ditolak']);
    }

    public function test_status_presentation_distinguishes_each_verification_status(): void
    {
        $statuses = [
            JobVacancy::STATUS_DRAFT,
            JobVacancy::STATUS_PENDING_VERIFICATION,
            JobVacancy::STATUS_APPROVED,
            JobVacancy::STATUS_NEEDS_REVISION,
            JobVacancy::STATUS_REJECTED,
        ];

        $metas = array_map(fn (string $status): array => JobVacancy::statusMeta($status), $statuses);

        $labels = array_column($metas, 'label');
        $badgeClasses = array_column($metas, 'badge_class');

        $this->assertCount(count($statuses), array_unique($labels));
        $this->assertCount(count($statuses), array_unique($badgeClasses));
    }

    private function vacancyFor(User $employer, ?string $position, string $status = 'draft', ?string $decisionNote = null): JobVacancy
    {
        $vacancy = new JobVacancy([
            'position' => $position,
            'description' => 'Mengelola data lokasi kerja.',
        ]);
        $vacancy->employer_id = $employer->id;
        $vacancy->status = $status;
        $vacancy->decision_note = $decisionNote;
        if ($status === JobVacancy::STATUS_APPROVED) {
            $vacancy->location = 'Bandung';
            $vacancy->verification_decision = JobVacancy::DECISION_APPROVED;
            $vacancy->verified_at = now();
            $vacancy->published_at = now();
        }
        $vacancy->save();

        return $vacancy;
    }
}
