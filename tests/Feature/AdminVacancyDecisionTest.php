<?php

namespace Tests\Feature;

use App\Enums\EmploymentType;
use App\Enums\WorkArrangement;
use App\Models\JobVacancy;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminVacancyDecisionTest extends TestCase
{
    use RefreshDatabase;

    private function createVacancy(User $employer, string $status = JobVacancy::STATUS_PENDING_VERIFICATION, array $overrides = []): JobVacancy
    {
        $vacancy = new JobVacancy(array_merge([
            'position' => 'Analis Data',
            'location' => 'Bandung',
            'description' => 'Mengelola dan menganalisis data operasional.',
            'employment_type' => EmploymentType::FULL_TIME->value,
            'work_arrangement' => WorkArrangement::HYBRID->value,
            'required_skills' => ['Microsoft Excel', 'SQL'],
            'languages' => ['Bahasa Indonesia'],
            'language_levels' => ['Penutur asli atau bilingual'],
            'experience_requirements' => [['field' => 'Analisis Data', 'months' => 12]],
            'education_level' => 'S1',
            'education_field' => 'Statistika',
        ], $overrides));

        $vacancy->employer_id = $employer->id;
        $vacancy->status = $status;
        if ($status === JobVacancy::STATUS_APPROVED) {
            $vacancy->verification_decision = JobVacancy::DECISION_APPROVED;
            $vacancy->verified_at = now();
            $vacancy->published_at = now();
        }
        $vacancy->save();

        return $vacancy;
    }

    public function test_only_admin_can_view_detail_and_submit_decision(): void
    {
        $employer = User::factory()->employer()->create();
        $jobSeeker = User::factory()->jobSeeker()->create();
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $vacancy = $this->createVacancy($employer);

        $showUrl = route('admin.vacancies.show', $vacancy->id);
        $decideUrl = route('admin.vacancies.decide', $vacancy->id);

        $this->get($showUrl)->assertRedirect(route('login'));
        $this->patch($decideUrl, [
            'decision' => JobVacancy::STATUS_REJECTED,
            'decision_note' => 'Deskripsi pekerjaan tidak sesuai ketentuan.',
        ])->assertRedirect(route('login'));

        foreach ([$employer, $jobSeeker] as $unauthorizedUser) {
            $this->actingAs($unauthorizedUser)->get($showUrl)->assertForbidden();
            $this->actingAs($unauthorizedUser)->patch($decideUrl, [
                'decision' => JobVacancy::STATUS_REJECTED,
                'decision_note' => 'Deskripsi pekerjaan tidak sesuai ketentuan.',
            ])->assertForbidden();
        }

        $this->assertDatabaseHas('job_vacancies', [
            'id' => $vacancy->id,
            'status' => JobVacancy::STATUS_PENDING_VERIFICATION,
            'decision_note' => null,
        ]);

        $this->actingAs($admin)->get($showUrl)
            ->assertOk()
            ->assertSee('Analis Data')
            ->assertSee('data-verification-actions', false);
    }

    public function test_admin_can_reject_pending_vacancy_and_owner_sees_reason_while_inactive(): void
    {
        $employer = User::factory()->employer()->create();
        $otherEmployer = User::factory()->employer()->create();
        $jobSeeker = User::factory()->jobSeeker()->create();
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $vacancy = $this->createVacancy($employer, JobVacancy::STATUS_PENDING_VERIFICATION, [
            'position' => 'Staf Keuangan',
        ]);
        $approvedVacancy = $this->createVacancy($employer, JobVacancy::STATUS_APPROVED, [
            'position' => 'Staf Operasional',
        ]);

        $reason = 'Lowongan mengandung persyaratan yang bertentangan dengan aturan ketenagakerjaan.';

        $this->actingAs($admin)
            ->patch(route('admin.vacancies.decide', $vacancy->id), [
                'decision' => JobVacancy::STATUS_REJECTED,
                'decision_note' => $reason,
            ])
            ->assertRedirect(route('admin.vacancies.queue'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('job_vacancies', [
            'id' => $vacancy->id,
            'status' => JobVacancy::STATUS_REJECTED,
            'decision_note' => $reason,
            'reviewed_by' => $admin->id,
        ]);
        $this->assertNotNull($vacancy->fresh()->reviewed_at);

        // Tidak lagi tampil di antrean verifikasi
        $this->actingAs($admin)->get(route('admin.vacancies.queue'))
            ->assertOk()
            ->assertDontSee('Staf Keuangan');

        // Tidak tampil sebagai lowongan aktif
        $this->assertFalse($vacancy->fresh()->isActive());
        $this->assertSame([$approvedVacancy->id], JobVacancy::active()->pluck('id')->all());
        $this->actingAs($jobSeeker)->getJson(route('lowongan.index'))
            ->assertOk()
            ->assertJsonFragment(['position' => 'Staf Operasional'])
            ->assertJsonMissing(['position' => 'Staf Keuangan']);

        // Perusahaan pemilik melihat status, alasan, dan tindak lanjut; tidak bisa edit pengajuan yang ditolak
        $this->actingAs($employer)->get(route('kelola-lowongan.index'))
            ->assertOk()
            ->assertSee('Staf Keuangan')
            ->assertSee('Ditolak')
            ->assertSee($reason);

        $this->actingAs($employer)->get(route('kelola-lowongan.show', $vacancy->id))
            ->assertOk()
            ->assertSee('Ditolak')
            ->assertSee($reason)
            ->assertSee('Pengajuan lowongan ditolak')
            ->assertDontSee(route('employer.drafts.edit', $vacancy->id));

        $this->actingAs($employer)->get(route('employer.drafts.edit', $vacancy->id))->assertNotFound();
        $this->actingAs($otherEmployer)->get(route('kelola-lowongan.show', $vacancy->id))->assertNotFound();
    }

    public function test_admin_can_request_revision_and_employer_can_revise_and_resubmit(): void
    {
        $employer = User::factory()->employer()->create();
        $jobSeeker = User::factory()->jobSeeker()->create();
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $vacancy = $this->createVacancy($employer, JobVacancy::STATUS_PENDING_VERIFICATION, [
            'position' => 'Desainer Produk',
        ]);

        $revisionNote = 'Mohon lengkapi deskripsi pekerjaan dan cantumkan detail keterampilan wajib secara spesifik.';

        $this->actingAs($admin)
            ->patch(route('admin.vacancies.decide', $vacancy->id), [
                'decision' => JobVacancy::STATUS_NEEDS_REVISION,
                'decision_note' => $revisionNote,
            ])
            ->assertRedirect(route('admin.vacancies.queue'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('job_vacancies', [
            'id' => $vacancy->id,
            'status' => JobVacancy::STATUS_NEEDS_REVISION,
            'decision_note' => $revisionNote,
            'reviewed_by' => $admin->id,
        ]);

        // Tidak tampil di antrean maupun lowongan aktif
        $this->actingAs($admin)->get(route('admin.vacancies.queue'))
            ->assertOk()
            ->assertDontSee('Desainer Produk');
        $this->assertFalse($vacancy->fresh()->isActive());
        $this->actingAs($jobSeeker)->getJson(route('lowongan.index'))
            ->assertOk()
            ->assertJsonMissing(['position' => 'Desainer Produk']);

        // Pemilik melihat catatan perbaikan dan tombol tindak lanjut
        $this->actingAs($employer)->get(route('kelola-lowongan.show', $vacancy->id))
            ->assertOk()
            ->assertSee('Perlu perbaikan')
            ->assertSee($revisionNote)
            ->assertSee('Perbaiki pengajuan')
            ->assertSee(route('employer.drafts.edit', $vacancy->id));

        // Pemilik membuka form perbaikan, melihat catatan admin, lalu menyimpan dan mengajukan ulang
        $this->actingAs($employer)->get(route('employer.drafts.edit', $vacancy->id))
            ->assertOk()
            ->assertSee('Perbaiki pengajuan lowongan')
            ->assertSee($revisionNote)
            ->assertSee('Simpan & ajukan ulang');

        $this->actingAs($employer)->patch(route('employer.drafts.update', $vacancy->id), [
            'position' => 'Desainer Produk Senior',
            'location' => 'Bandung',
            'employment_type' => EmploymentType::FULL_TIME->value,
            'work_arrangement' => WorkArrangement::HYBRID->value,
            'description' => 'Merancang antarmuka pengguna dan melakukan riset pengalaman pengguna.',
            'required_skills' => 'Figma, Design System',
            'languages' => 'Bahasa Indonesia',
            'language_levels' => ['Penutur asli atau bilingual'],
            'experience_requirements' => [['field' => 'UI/UX Design', 'months' => 24]],
            'education_level' => 'S1',
            'education_field' => 'Desain Komunikasi Visual',
            'submit_action' => 'resubmit',
        ])->assertRedirect(route('kelola-lowongan.show', $vacancy->id));

        $this->assertDatabaseHas('job_vacancies', [
            'id' => $vacancy->id,
            'position' => 'Desainer Produk Senior',
            'status' => JobVacancy::STATUS_PENDING_VERIFICATION,
            'decision_note' => null,
        ]);

        // Muncul kembali di antrean verifikasi admin
        $this->actingAs($admin)->get(route('admin.vacancies.queue'))
            ->assertOk()
            ->assertSee('Desainer Produk Senior');
    }

    public function test_decision_validates_status_note_and_pending_workflow(): void
    {
        $employer = User::factory()->employer()->create();
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $pending = $this->createVacancy($employer, JobVacancy::STATUS_PENDING_VERIFICATION);

        $this->actingAs($admin)
            ->from(route('admin.vacancies.show', $pending->id))
            ->patch(route('admin.vacancies.decide', $pending->id), [
                'decision' => 'approved',
                'decision_note' => 'Catatan cukup panjang untuk validasi.',
            ])
            ->assertRedirect(route('admin.vacancies.show', $pending->id))
            ->assertSessionHasErrors('decision');

        $this->actingAs($admin)
            ->from(route('admin.vacancies.show', $pending->id))
            ->patch(route('admin.vacancies.decide', $pending->id), [
                'decision' => JobVacancy::STATUS_REJECTED,
                'decision_note' => 'Pendek',
            ])
            ->assertRedirect(route('admin.vacancies.show', $pending->id))
            ->assertSessionHasErrors('decision_note');

        $this->actingAs($admin)
            ->patchJson(route('admin.vacancies.decide', $pending->id), [
                'decision' => JobVacancy::STATUS_REJECTED,
                'decision_note' => '   ',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('decision_note');

        foreach ([
            JobVacancy::STATUS_DRAFT,
            JobVacancy::STATUS_APPROVED,
            JobVacancy::STATUS_REJECTED,
            JobVacancy::STATUS_NEEDS_REVISION,
        ] as $nonPendingStatus) {
            $vacancy = $this->createVacancy($employer, $nonPendingStatus);

            $this->actingAs($admin)
                ->patchJson(route('admin.vacancies.decide', $vacancy->id), [
                    'decision' => JobVacancy::STATUS_REJECTED,
                    'decision_note' => 'Alasan penolakan yang valid dan jelas.',
                ])
                ->assertUnprocessable();

            $this->assertDatabaseHas('job_vacancies', [
                'id' => $vacancy->id,
                'status' => $nonPendingStatus,
            ]);
        }
    }
}
