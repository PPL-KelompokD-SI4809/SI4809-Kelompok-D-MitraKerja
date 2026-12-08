<?php

namespace Tests\Feature;

use App\Enums\EmploymentType;
use App\Enums\WorkArrangement;
use App\Models\JobVacancy;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class JobVacancyWorkTypeTest extends TestCase
{
    use RefreshDatabase;

    private function completePayload(array $overrides = []): array
    {
        return array_replace([
            'position' => 'Operator Produksi',
            'location' => 'Yogyakarta',
            'description' => 'Mengoperasikan mesin produksi sesuai SOP.',
            'employment_type' => EmploymentType::FULL_TIME->value,
            'work_arrangement' => WorkArrangement::SHIFT->value,
            'required_skills' => 'Keselamatan Kerja',
            'languages' => 'Bahasa Indonesia',
            'language_levels' => ['Penutur asli atau bilingual'],
            'experience_requirements' => [['field' => 'Produksi', 'months' => 6]],
            'education_level' => 'SMA/SMK',
            'education_field' => 'Teknik Mesin',
        ], $overrides);
    }

    /**
     * Kriteria Selesai: Daftar pilihan tipe kerja dikonfirmasi tim.
     */
    public function test_work_type_and_arrangement_enums_match_confirmed_team_options(): void
    {
        $this->assertSame(
            ['Penuh waktu', 'Paruh waktu', 'Kontrak', 'Magang', 'Freelance'],
            EmploymentType::values()
        );

        $this->assertSame(
            ['On-site', 'Hybrid', 'Remote', 'Shift'],
            WorkArrangement::values()
        );
    }

    /**
     * Kriteria Selesai: Pengguna dapat memilih semua nilai yang valid,
     * nilai tersimpan dan dapat dibaca kembali pada form detail dan kartu.
     */
    public function test_employer_can_select_save_and_read_back_all_valid_work_types(): void
    {
        $employer = User::factory()->employer()->create();
        $this->actingAs($employer);

        // Pastikan formulir menampilkan semua opsi yang disepakati termasuk Shift
        $formPage = $this->get(route('employer.drafts.create'))->assertOk();
        foreach (EmploymentType::values() as $type) {
            $formPage->assertSee($type);
        }
        foreach (WorkArrangement::values() as $arrangement) {
            $formPage->assertSee($arrangement);
        }

        // Uji simpan semua kombinasi nilai valid melalui halaman form web
        foreach (EmploymentType::values() as $index => $type) {
            $arrangement = WorkArrangement::values()[$index % count(WorkArrangement::values())];

            $response = $this->post(route('employer.drafts.store'), $this->completePayload([
                'position' => "Posisi {$type}",
                'employment_type' => $type,
                'work_arrangement' => $arrangement,
            ]));

            $vacancy = JobVacancy::where('position', "Posisi {$type}")->firstOrFail();
            $response->assertRedirect(route('employer.drafts.edit', $vacancy->id));

            $this->assertDatabaseHas('job_vacancies', [
                'id' => $vacancy->id,
                'employer_id' => $employer->id,
                'employment_type' => $type,
                'work_arrangement' => $arrangement,
            ]);

            // Nilai tersimpan terbaca kembali pada halaman edit (selected) dan kartu daftar draft
            $this->get(route('employer.drafts.edit', $vacancy->id))
                ->assertOk()
                ->assertSee("value=\"{$type}\" selected", false)
                ->assertSee("value=\"{$arrangement}\" selected", false);

            $this->get(route('employer.drafts.index'))
                ->assertOk()
                ->assertSee("{$type} · {$arrangement}");
        }
    }

    /**
     * Kriteria Selesai: Pengguna dapat memperbarui tipe kerja dan pengaturan kerja
     * pada lowongan yang sudah tersimpan.
     */
    public function test_employer_can_update_existing_vacancy_work_type_and_arrangement(): void
    {
        $employer = User::factory()->employer()->create();
        $this->actingAs($employer);

        $this->post(route('employer.drafts.store'), $this->completePayload([
            'employment_type' => EmploymentType::FULL_TIME->value,
            'work_arrangement' => WorkArrangement::ON_SITE->value,
        ]))->assertRedirect();

        $vacancy = JobVacancy::where('employer_id', $employer->id)->firstOrFail();

        $this->patch(route('employer.drafts.update', $vacancy->id), $this->completePayload([
            'employment_type' => EmploymentType::CONTRACT->value,
            'work_arrangement' => WorkArrangement::HYBRID->value,
        ]))->assertRedirect(route('employer.drafts.edit', $vacancy->id));

        $vacancy->refresh();
        $this->assertSame(EmploymentType::CONTRACT->value, $vacancy->employment_type);
        $this->assertSame(WorkArrangement::HYBRID->value, $vacancy->work_arrangement);
        $this->assertSame('Kontrak · Hybrid', $vacancy->workTypeSummary());
    }

    /**
     * Kriteria Selesai: Nilai yang tidak termasuk pilihan ditolak (Web & JSON API).
     */
    public function test_invalid_or_unlisted_work_type_values_are_rejected(): void
    {
        $employer = User::factory()->employer()->create();
        $this->actingAs($employer);

        $invalidValues = [
            'Fulltime',
            'Part-time',
            'WFO',
            'Lembur',
            'penuh waktu',
            'shift',
            'Sembarang',
        ];

        foreach ($invalidValues as $invalid) {
            // Uji pada form web
            $this->from(route('employer.drafts.create'))
                ->post(route('employer.drafts.store'), $this->completePayload([
                    'employment_type' => $invalid,
                    'work_arrangement' => $invalid,
                ]))
                ->assertRedirect(route('employer.drafts.create'))
                ->assertSessionHasErrors(['employment_type', 'work_arrangement']);

            // Uji pada JSON API
            $this->postJson(route('vacancy.drafts.store'), [
                'position' => 'Test Invalid',
                'employment_type' => $invalid,
                'work_arrangement' => $invalid,
            ])->assertUnprocessable()->assertJsonValidationErrors(['employment_type', 'work_arrangement']);
        }

        // Uji input array dan kosong pada web form
        $this->from(route('employer.drafts.create'))
            ->post(route('employer.drafts.store'), $this->completePayload([
                'employment_type' => '',
                'work_arrangement' => ['Hybrid'],
            ]))
            ->assertSessionHasErrors(['employment_type', 'work_arrangement']);

        $this->assertDatabaseCount('job_vacancies', 0);
    }

    /**
     * Kriteria Selesai: Label tipe kerja tidak disimpulkan atau diubah oleh sistem tanpa input.
     */
    public function test_system_never_infers_or_alters_work_type_labels_without_explicit_input(): void
    {
        $employer = User::factory()->employer()->create();
        $this->actingAs($employer);

        // 1. Buat draft dengan judul/lokasi yang mengandung kata kunci tipe kerja ("Shift", "Remote", "Full Time")
        //    tanpa mengirimkan employment_type dan work_arrangement
        $created = $this->postJson(route('vacancy.drafts.store'), [
            'position' => 'Operator Full Time Shift Malam',
            'location' => 'Remote Area',
            'description' => 'Kerja onsite atau hybrid sesuai kebutuhan.',
        ])->assertCreated();

        $vacancy = JobVacancy::findOrFail($created->json('id'));

        // Sistem tidak boleh menyimpulkan nilai default dari kata kunci di judul/deskripsi
        $this->assertNull($vacancy->employment_type);
        $this->assertNull($vacancy->work_arrangement);
        $this->assertSame([], $vacancy->workTypeLabels());
        $this->assertNull($vacancy->workTypeSummary());

        // Kartu draft tidak boleh menampilkan label tipe kerja buatan sistem
        $cardResponse = $this->get(route('employer.drafts.index'))->assertOk();
        $cardResponse->assertSee('Operator Full Time Shift Malam');
        $cardResponse->assertSee('Remote Area · Draft');
        $cardResponse->assertDontSee('Penuh waktu');

        // 2. Jika nilai sudah dipilih eksplisit, pembaruan field lain tidak boleh mengubah tipe kerja
        $this->patchJson(route('vacancy.drafts.update', $vacancy->id), [
            'employment_type' => EmploymentType::PART_TIME->value,
            'work_arrangement' => WorkArrangement::SHIFT->value,
        ])->assertOk();

        $this->patchJson(route('vacancy.drafts.update', $vacancy->id), [
            'position' => 'Staf Full Time Remote',
        ])->assertOk();

        $vacancy->refresh();
        $this->assertSame(EmploymentType::PART_TIME->value, $vacancy->employment_type);
        $this->assertSame(WorkArrangement::SHIFT->value, $vacancy->work_arrangement);
    }

    /**
     * Kriteria Selesai: Hanya pemilik lowongan (employer) yang berhak mengatur atau membaca draft-nya.
     */
    public function test_only_owning_employer_can_manage_work_type_on_their_vacancy(): void
    {
        $owner = User::factory()->employer()->create();
        $otherEmployer = User::factory()->employer()->create();
        $jobSeeker = User::factory()->jobSeeker()->create();

        $this->actingAs($owner)->postJson(route('vacancy.drafts.store'), [
            'position' => 'Analis',
            'employment_type' => EmploymentType::FULL_TIME->value,
            'work_arrangement' => WorkArrangement::HYBRID->value,
        ])->assertCreated();

        $vacancy = JobVacancy::where('employer_id', $owner->id)->firstOrFail();

        $this->actingAs($otherEmployer)
            ->patchJson(route('vacancy.drafts.update', $vacancy->id), [
                'employment_type' => EmploymentType::FREELANCE->value,
                'work_arrangement' => WorkArrangement::REMOTE->value,
            ])
            ->assertNotFound();

        $this->actingAs($jobSeeker)
            ->patchJson(route('vacancy.drafts.update', $vacancy->id), [
                'employment_type' => EmploymentType::FREELANCE->value,
            ])
            ->assertForbidden();

        $vacancy->refresh();
        $this->assertSame(EmploymentType::FULL_TIME->value, $vacancy->employment_type);
        $this->assertSame(WorkArrangement::HYBRID->value, $vacancy->work_arrangement);
    }
}
