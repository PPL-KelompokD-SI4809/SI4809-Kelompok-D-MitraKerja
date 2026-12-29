<?php

namespace Tests\Feature;

use App\Models\JobVacancy;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class JobVacancyDetailQualificationVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_job_detail_and_qualification_fields_are_available_stored_and_readable_for_review(): void
    {
        $employer = User::factory()->employer()->create();
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($employer)
            ->get(route('employer.drafts.create'))
            ->assertOk()
            ->assertSee('name="position"', false)
            ->assertSee('name="description"', false)
            ->assertSee('name="location"', false)
            ->assertSee('name="qualifications"', false)
            ->assertSee('name="required_skills"', false)
            ->assertSee('name="languages"', false);

        $payload = [
            'position' => 'Staff Administrasi Gudang SKM-50',
            'description' => 'Mencatat keluar masuk barang dan menyusun laporan stok harian.',
            'location' => 'Semarang',
            'employment_type' => 'Penuh waktu',
            'work_arrangement' => 'On-site',
            'qualifications' => 'Teliti, jujur, dan mampu bekerja dalam tim.',
            'required_skills' => ['Microsoft Excel', 'Administrasi Gudang'],
            'languages' => ['Bahasa Indonesia'],
            'language_levels' => ['Mahir'],
            'experience_requirements' => [['field' => 'Logistik', 'months' => 12]],
            'education_level' => 'Diploma',
            'education_field' => 'Manajemen Logistik',
        ];

        // Pengisian detail pekerjaan tidak boleh mengatur status persetujuan secara langsung.
        $this->post(route('employer.drafts.store'), array_merge($payload, [
            'status' => JobVacancy::STATUS_APPROVED,
        ]))->assertSessionHasErrors('status');
        $this->assertDatabaseCount('job_vacancies', 0);

        $this->post(route('employer.drafts.store'), $payload)
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $vacancy = JobVacancy::where('employer_id', $employer->id)->sole();

        $this->assertSame('Staff Administrasi Gudang SKM-50', $vacancy->position);
        $this->assertSame('Mencatat keluar masuk barang dan menyusun laporan stok harian.', $vacancy->description);
        $this->assertSame('Semarang', $vacancy->location);
        $this->assertSame('Teliti, jujur, dan mampu bekerja dalam tim.', $vacancy->qualifications);
        $this->assertSame(['Microsoft Excel', 'Administrasi Gudang'], $vacancy->required_skills);
        $this->assertSame(['Bahasa Indonesia'], $vacancy->languages);
        $this->assertSame(['Mahir'], $vacancy->language_levels);
        $this->assertSame([['field' => 'Logistik', 'months' => 12]], $vacancy->experience_requirements);
        $this->assertSame('Diploma', $vacancy->education_level);
        $this->assertSame('Manajemen Logistik', $vacancy->education_field);

        // Pengisian detail pekerjaan tidak mengatur status persetujuan atau publikasi.
        $this->assertSame(JobVacancy::STATUS_DRAFT, $vacancy->status);
        $this->assertNull($vacancy->verification_decision);
        $this->assertNull($vacancy->verified_at);
        $this->assertNull($vacancy->published_at);

        // Data dapat dibaca kembali pada tampilan detail perusahaan.
        $this->get(route('kelola-lowongan.show', $vacancy->id))
            ->assertOk()
            ->assertSeeText('Staff Administrasi Gudang SKM-50')
            ->assertSeeText('Mencatat keluar masuk barang dan menyusun laporan stok harian.')
            ->assertSeeText('Semarang')
            ->assertSeeText('Teliti, jujur, dan mampu bekerja dalam tim.');

        // Setelah diajukan, data terbaca pada halaman review Admin tanpa status disetujui/terpublikasi.
        $this->post(route('kelola-lowongan.submit', $vacancy->id))->assertRedirect();
        $vacancy->refresh();

        $this->assertSame(JobVacancy::STATUS_PENDING_VERIFICATION, $vacancy->status);
        $this->assertNull($vacancy->verified_at);
        $this->assertNull($vacancy->published_at);

        $this->actingAs($admin)
            ->get(route('admin.vacancies.show', $vacancy->id))
            ->assertOk()
            ->assertSeeText('Staff Administrasi Gudang SKM-50')
            ->assertSeeText('Mencatat keluar masuk barang dan menyusun laporan stok harian.')
            ->assertSeeText('Semarang')
            ->assertSeeText('Teliti, jujur, dan mampu bekerja dalam tim.')
            ->assertSeeText('Microsoft Excel')
            ->assertSeeText('Manajemen Logistik');
    }

    public function test_invalid_or_missing_required_job_details_are_rejected_with_clear_messages_on_submission(): void
    {
        $employer = User::factory()->employer()->create();
        $this->actingAs($employer);

        $this->post(route('employer.drafts.store'), [
            'qualifications' => 'Siap bekerja shift.',
        ])->assertSessionHasErrors([
            'position',
            'description',
            'location',
        ]);

        $this->assertDatabaseCount('job_vacancies', 0);

        $draft = new JobVacancy([
            'qualifications' => 'Siap bekerja shift.',
        ]);
        $draft->employer_id = $employer->id;
        $draft->status = JobVacancy::STATUS_DRAFT;
        $draft->save();

        $this->post(route('kelola-lowongan.submit', $draft->id))
            ->assertRedirect(route('employer.drafts.edit', $draft->id))
            ->assertSessionHasErrors([
                'position' => 'Kolom posisi pekerjaan wajib diisi.',
                'description',
                'location',
                'employment_type',
                'work_arrangement',
                'required_skills',
                'language_levels',
                'experience_requirements.0.field',
            ]);

        $this->assertDatabaseHas('job_vacancies', [
            'id' => $draft->id,
            'status' => JobVacancy::STATUS_DRAFT,
            'verified_at' => null,
            'published_at' => null,
        ]);
    }
}
