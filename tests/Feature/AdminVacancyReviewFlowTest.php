<?php

namespace Tests\Feature;

use App\Enums\EmploymentType;
use App\Enums\WorkArrangement;
use App\Models\JobVacancy;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminVacancyReviewFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_skm57_admin_detail_shows_complete_record_handles_empty_fields_preserves_queue_page_and_is_read_only(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $employer = User::factory()->employer()->create(['name' => 'PT Mitra Nusantara']);
        $employer->companyProfile()->forceCreate([
            'company_name' => 'PT Mitra Nusantara Tbk',
            'industry' => 'Teknologi Informasi',
            'address' => 'Jl. Sudirman Kav. 10, Jakarta',
            'contact_email' => 'rekrutmen@mitranusantara.co.id',
            'phone' => '081234567890',
            'website' => 'https://mitranusantara.co.id',
        ]);

        // Buat 16 pengajuan agar muncul halaman 2 pada pagination (15 per halaman)
        $firstVacancy = null;
        for ($i = 1; $i <= 16; $i++) {
            $v = new JobVacancy([
                'position' => 'Posisi Antrean '.$i,
                'location' => 'Jakarta',
                'description' => 'Deskripsi lengkap '.$i,
            ]);
            $v->employer_id = $employer->id;
            $v->status = JobVacancy::STATUS_PENDING_VERIFICATION;
            $v->updated_at = now()->subMinutes(20 - $i);
            $v->save();

            if ($i === 16) {
                // Kosongkan beberapa field opsional pada item halaman 2 untuk menguji "Belum diisi"
                $v->forceFill([
                    'description' => null,
                    'qualifications' => null,
                    'requirements' => null,
                    'employment_type' => null,
                    'work_arrangement' => null,
                    'education_level' => null,
                    'required_skills' => null,
                    'preferred_skills' => null,
                    'languages' => null,
                    'experience_requirements' => null,
                ])->save();
                $firstVacancy = $v->fresh();
            }
        }

        // Buka antrean halaman 2 dan pastikan link detail membawa konteks ?page=2
        $queuePage2 = $this->actingAs($admin)->get(route('admin.vacancies.queue', ['page' => 2]));
        $queuePage2->assertOk()
            ->assertSee('Posisi Antrean 16')
            ->assertSee(route('admin.vacancies.show', ['id' => $firstVacancy->id, 'page' => 2]), false);

        // Buka detail pengajuan dari halaman 2
        $detailResponse = $this->actingAs($admin)->get(route('admin.vacancies.show', ['id' => $firstVacancy->id, 'page' => 2]));
        $detailResponse->assertOk()
            ->assertSee('Posisi Antrean 16')
            ->assertSee('PT Mitra Nusantara Tbk')
            ->assertSee('Teknologi Informasi')
            ->assertSee('rekrutmen@mitranusantara.co.id')
            ->assertSee('Belum diisi')
            ->assertSee(route('admin.vacancies.queue', ['page' => 2]), false);

        // Pastikan membuka detail tidak mengubah data record pengajuan
        $afterOpen = $firstVacancy->fresh();
        $this->assertSame(JobVacancy::STATUS_PENDING_VERIFICATION, $afterOpen->status);
        $this->assertNull($afterOpen->decision_note);
        $this->assertNull($afterOpen->verified_by);
        $this->assertNull($afterOpen->verified_at);
        $this->assertNull($afterOpen->published_at);
        $this->assertTrue($firstVacancy->updated_at->equalTo($afterOpen->updated_at));

        // Otorisasi: akun perusahaan dan pencari kerja ditolak saat akses detail Admin langsung
        $jobSeeker = User::factory()->jobSeeker()->create();
        $this->actingAs($employer)->get(route('admin.vacancies.show', $firstVacancy->id))->assertForbidden();
        $this->actingAs($jobSeeker)->get(route('admin.vacancies.show', $firstVacancy->id))->assertForbidden();
    }

    public function test_skm62_full_submission_verification_publication_and_role_access_flow(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $employer = User::factory()->employer()->create(['name' => 'PT Uji Verifikasi']);
        $employer->companyProfile()->forceCreate([
            'company_name' => 'PT Uji Verifikasi Indonesia',
            'industry' => 'Teknologi',
            'address' => 'Bandung',
        ]);
        $jobSeeker = User::factory()->jobSeeker()->create();

        // Tahap 1: Buat draft melalui endpoint resmi perusahaan
        $createDraft = function (string $position, string $description) use ($employer): JobVacancy {
            $this->actingAs($employer)->post(route('employer.drafts.store'), [
                'position' => $position,
                'location' => 'Bandung',
                'employment_type' => EmploymentType::FULL_TIME->value,
                'work_arrangement' => WorkArrangement::HYBRID->value,
                'description' => $description,
                'required_skills' => 'PHP, Laravel',
                'languages' => 'Bahasa Indonesia',
                'language_levels' => ['Penutur asli atau bilingual'],
                'experience_requirements' => [['field' => 'Pengembangan Perangkat Lunak', 'months' => 12]],
                'education_level' => 'S1',
                'education_field' => 'Informatika',
            ])->assertRedirect();

            return JobVacancy::where('employer_id', $employer->id)
                ->where('position', $position)
                ->latest('id')
                ->firstOrFail();
        };

        $vacancy1 = $createDraft('Backend Engineer SKM62', 'Mengembangkan API MitraKerja.');
        $vacancy2 = $createDraft('Marketing Illegal SKM62', 'Deskripsi pengajuan untuk ditolak.');
        $vacancy3 = $createDraft('UI Designer SKM62', 'Deskripsi awal yang perlu dilengkapi.');
        $draftOnly = $createDraft('Draft Rahasia SKM62', 'Draft belum diajukan.');

        // Ajukan 3 lowongan ke antrean verifikasi (draftOnly tetap draft)
        foreach ([$vacancy1, $vacancy2, $vacancy3] as $submitted) {
            $submitted->status = JobVacancy::STATUS_PENDING_VERIFICATION;
            $submitted->save();
        }

        // Tahap 2: Admin buka antrean & detail, uji validasi catatan, dan jalankan 3 keputusan berbeda
        $this->actingAs($admin)->get(route('admin.vacancies.queue'))
            ->assertOk()
            ->assertSee('Backend Engineer SKM62')
            ->assertSee('Marketing Illegal SKM62')
            ->assertSee('UI Designer SKM62')
            ->assertDontSee('Draft Rahasia SKM62');

        // Validasi catatan keputusan (< 10 karakter / kosong harus ditolak)
        $detailUrl = route('admin.vacancies.show', $vacancy2->id);
        $this->get($detailUrl)->assertOk()
            ->assertSeeInOrder(['Tolak pengajuan', 'Minta perbaikan', 'Setujui & Publikasikan'])
            ->assertDontSee('data-restore-decision', false);
        $this->actingAs($admin)->from($detailUrl)->patch(route('admin.vacancies.decide', $vacancy2->id), [
            'decision' => JobVacancy::STATUS_REJECTED,
            'decision_note' => 'Pendek',
        ])->assertRedirect($detailUrl)->assertSessionHasErrors('decision_note');
        $this->get($detailUrl)->assertOk()
            ->assertSee('data-restore-decision="'.JobVacancy::STATUS_REJECTED.'"', false)
            ->assertSee('Pendek')
            ->assertSee('Alasan atau catatan minimal 10 karakter agar dapat ditindaklanjuti.');

        // Keputusan 1: Setujui
        $this->actingAs($admin)->post(route('admin.vacancies.approve', $vacancy1->id))
            ->assertRedirect(route('admin.vacancies.queue'))
            ->assertSessionHas('success');
        $this->get(route('admin.vacancies.queue'))->assertSee('data-toast', false)
            ->assertSee('Lowongan berhasil disetujui dan dipublikasikan.');

        // Keputusan 2: Tolak
        $rejectReason = 'Lowongan mengandung persyaratan yang tidak sesuai ketentuan ketenagakerjaan.';
        $this->actingAs($admin)->patch(route('admin.vacancies.decide', $vacancy2->id), [
            'decision' => JobVacancy::STATUS_REJECTED,
            'decision_note' => $rejectReason,
        ])->assertRedirect(route('admin.vacancies.queue'))
            ->assertSessionHas('success');
        $this->get(route('admin.vacancies.queue'))->assertSee('data-toast', false)
            ->assertSee('Pengajuan lowongan ditolak dan alasan telah disimpan.');

        // Keputusan 3: Minta perbaikan
        $revisionReason = 'Mohon lengkapi deskripsi tanggung jawab harian dan rentang pengalaman.';
        $this->actingAs($admin)->patch(route('admin.vacancies.decide', $vacancy3->id), [
            'decision' => JobVacancy::STATUS_NEEDS_REVISION,
            'decision_note' => $revisionReason,
        ])->assertRedirect(route('admin.vacancies.queue'))
            ->assertSessionHas('success');
        $this->get(route('admin.vacancies.queue'))->assertSee('data-toast', false)
            ->assertSee('Permintaan perbaikan lowongan dan catatan telah dikirim ke perusahaan.');

        // Tahap 3: Verifikasi dari sisi perusahaan
        $this->actingAs($employer)->get(route('kelola-lowongan.index'))
            ->assertOk()
            ->assertSee('Backend Engineer SKM62')
            ->assertSee('Disetujui')
            ->assertSee('Marketing Illegal SKM62')
            ->assertSee('Ditolak')
            ->assertSee('UI Designer SKM62')
            ->assertSee('Perlu perbaikan')
            ->assertSee('Draft Rahasia SKM62');

        $this->actingAs($employer)->get(route('kelola-lowongan.show', $vacancy2->id))
            ->assertOk()
            ->assertSee($rejectReason);

        $this->actingAs($employer)->get(route('kelola-lowongan.show', $vacancy3->id))
            ->assertOk()
            ->assertSee($revisionReason)
            ->assertSee('Perbaiki pengajuan');

        // Tahap 4: Verifikasi lowongan publik (/cari-lowongan & /lowongan)
        $this->get(route('vacancies.search', ['q' => 'SKM62']))
            ->assertOk()
            ->assertSee('Backend Engineer SKM62')
            ->assertDontSee('Marketing Illegal SKM62')
            ->assertDontSee('UI Designer SKM62')
            ->assertDontSee('Draft Rahasia SKM62');

        $this->actingAs($jobSeeker)->getJson(route('lowongan.index'))
            ->assertOk()
            ->assertJsonCount(1, 'vacancies')
            ->assertJsonPath('vacancies.0.position', 'Backend Engineer SKM62');

        // Tahap 5: Verifikasi hak akses antarperan
        $this->actingAs($employer)->get(route('admin.vacancies.queue'))->assertForbidden();
        $this->actingAs($employer)->get(route('admin.vacancies.show', $vacancy1->id))->assertForbidden();
        $this->actingAs($employer)->post(route('admin.vacancies.approve', $vacancy1->id))->assertForbidden();
        $this->actingAs($employer)->patch(route('admin.vacancies.decide', $vacancy1->id), [
            'decision' => JobVacancy::STATUS_REJECTED,
            'decision_note' => 'Percobaan ilegal oleh akun perusahaan.',
        ])->assertForbidden();
    }
}
