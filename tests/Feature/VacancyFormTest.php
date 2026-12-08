<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VacancyFormTest extends TestCase
{
    use RefreshDatabase;

    public function test_employer_can_open_the_form_from_the_dashboard(): void
    {
        $this->actingAs(User::factory()->employer()->create());

        $this->get(route('dashboard.employer'))
            ->assertOk()
            ->assertSee(route('employer.vacancies.create'));

        $this->get(route('employer.vacancies.create'))
            ->assertOk()
            ->assertSeeText('Detail pekerjaan')
            ->assertSeeText('Persyaratan dan kualifikasi')
            ->assertSeeText('Simpan Draft')
            ->assertSeeText('Ajukan Lowongan');
    }

    public function test_guests_and_other_roles_cannot_open_or_post_the_form(): void
    {
        $form = route('employer.vacancies.create');
        $check = route('employer.vacancies.check');

        $this->get($form)->assertRedirect(route('login'));
        $this->post($check, ['action' => 'draft'])->assertRedirect(route('login'));

        $this->actingAs(User::factory()->jobSeeker()->create());

        $this->get($form)->assertForbidden();
        $this->post($check, ['action' => 'submit'])->assertForbidden();

        // Internal roles are outside the employer-only form, even if introduced later.
        $this->actingAs(User::factory()->make(['role' => 'admin']));

        $this->get($form)->assertForbidden();
        $this->post($check, ['action' => 'draft'])->assertForbidden();
    }

    public function test_submission_requires_all_fields_and_preserves_valid_input_on_error(): void
    {
        $this->actingAs(User::factory()->employer()->create());
        $check = route('employer.vacancies.check');
        $form = route('employer.vacancies.create');

        $this->post($check, ['action' => 'submit', 'title' => '  '])
            ->assertRedirect($form)
            ->assertSessionHasErrors(['title', 'location', 'employment_type', 'work_arrangement', 'description', 'requirements', 'qualifications']);

        $this->followingRedirects()->post($check, [
            'action' => 'submit',
            'title' => 'Staf Administrasi',
            'employment_type' => 'full_time',
        ])->assertOk()
            ->assertSee('value="Staf Administrasi"', false)
            ->assertSee('value="full_time" selected', false)
            ->assertSee('aria-describedby="location-error"', false)
            ->assertSeeText('Kolom lokasi kerja wajib diisi.');
    }

    public function test_draft_check_accepts_incomplete_input_and_explains_availability(): void
    {
        $this->actingAs(User::factory()->employer()->create());

        $this->followingRedirects()->post(route('employer.vacancies.check'), [
            'action' => 'draft',
            'description' => 'Melakukan rekap dokumen kantor.',
        ])->assertOk()
            ->assertSeeText('Isian telah diperiksa. Penyimpanan draft belum tersedia.')
            ->assertSeeText('Melakukan rekap dokumen kantor.')
            ->assertDontSeeText('Kolom nama posisi wajib diisi.');
    }

    public function test_invalid_fields_are_rejected_for_each_action(): void
    {
        $this->actingAs(User::factory()->employer()->create());

        foreach (['draft', 'submit'] as $action) {
            $this->post(route('employer.vacancies.check'), [
                'action' => $action,
                'title' => str_repeat('a', 256),
                'location' => ['Bandung'],
                'employment_type' => 'invalid',
                'work_arrangement' => 'invalid',
                'description' => str_repeat('a', 5001),
                'requirements' => 'Bersedia bekerja pada akhir pekan.',
                'qualifications' => 'Minimal D3.',
            ])->assertRedirect(route('employer.vacancies.create'))
                ->assertSessionHasErrors(['title', 'location', 'employment_type', 'work_arrangement', 'description'])
                ->assertSessionMissing('vacancy_form_notice');
        }

        $this->get(route('employer.vacancies.create'))
            ->assertOk()
            ->assertSeeText('Kolom lokasi kerja harus berupa teks.');
    }

    public function test_complete_form_passes_validation_without_claiming_to_submit(): void
    {
        $this->actingAs(User::factory()->employer()->create());

        $this->post(route('employer.vacancies.check'), [
            'action' => 'submit',
            'title' => 'Staf Administrasi',
            'location' => 'Jakarta Selatan',
            'employment_type' => 'part_time',
            'work_arrangement' => 'hybrid',
            'description' => 'Mengelola dokumen kantor.',
            'requirements' => 'Bersedia bekerja pada akhir pekan.',
            'qualifications' => 'Minimal D3 dan mampu menggunakan Microsoft Excel.',
        ])->assertRedirect(route('employer.vacancies.create'))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('vacancy_form_notice', 'Isian sudah lengkap. Pengiriman untuk verifikasi belum tersedia.')
            ->assertSessionHasInput('work_arrangement', 'hybrid');
    }

    public function test_the_form_requires_a_recognized_action(): void
    {
        $this->actingAs(User::factory()->employer()->create());

        foreach ([[], ['action' => 'publish'], ['action' => ['draft']]] as $input) {
            $this->post(route('employer.vacancies.check'), $input)
                ->assertRedirect(route('employer.vacancies.create'))
                ->assertSessionHasErrors(['action' => 'Pilih Simpan Draft atau Ajukan Lowongan.'])
                ->assertSessionMissing('vacancy_form_notice');
        }
    }
}
