<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CompanyProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_existing_employer_can_open_the_form_and_save_then_update_one_profile(): void
    {
        $employer = User::factory()->employer()->create();
        $edit = route('employer.profile.edit');
        $update = route('employer.profile.update');

        $this->actingAs($employer)->get(route('account'))
            ->assertSee(route('dashboard.employer'));
        $this->get(route('dashboard.employer'))->assertSee($edit);
        $this->get($edit)->assertOk()->assertViewHas('profile', null);

        $profile = [
            'company_name' => 'PT Mitra Awal',
            'industry' => 'Manufaktur',
            'address' => 'Jalan Merdeka 15, Bandung',
            'contact_email' => 'hr@example.com',
            'phone' => '+62 21 1234 5678',
            'website' => 'https://example.com',
            'description' => 'Penyedia peralatan industri.',
        ];

        $this->patch($update, $profile)
            ->assertRedirect($edit)
            ->assertSessionHas('status', 'Profil perusahaan berhasil disimpan.');
        $this->assertDatabaseHas('company_profiles', ['user_id' => $employer->id, ...$profile]);
        $profileId = $employer->companyProfile()->value('id');

        $profile['company_name'] = 'PT Mitra Baru';
        $profile['phone'] = '';

        $this->patch($update, $profile)->assertRedirect($edit);
        $this->assertDatabaseCount('company_profiles', 1);
        $this->assertDatabaseHas('company_profiles', [
            'id' => $profileId,
            'user_id' => $employer->id,
            ...$profile,
            'phone' => null,
        ]);
        $this->get($edit)->assertOk()->assertSee('PT Mitra Baru')->assertSee('hr@example.com');
    }

    public function test_profile_validation_rejects_invalid_data_without_saving_and_preserves_valid_input(): void
    {
        $employer = User::factory()->employer()->create();
        $edit = route('employer.profile.edit');

        $this->actingAs($employer)->from($edit)->patch(route('employer.profile.update'), [
            'company_name' => 'PT Mitra Contoh',
            'industry' => ['Manufaktur'],
            'address' => '   ',
            'contact_email' => 'email-tidak-valid',
            'phone' => '1-----2',
            'website' => 'ftp://example.com',
            'description' => str_repeat('a', 2001),
        ])->assertRedirect($edit)->assertSessionHasErrors([
            'industry', 'address', 'contact_email', 'phone', 'website', 'description',
        ])->assertSessionHasInput('company_name', 'PT Mitra Contoh');

        $this->get($edit)->assertOk()->assertSee('PT Mitra Contoh')->assertSee('industry-error');
        $this->assertDatabaseCount('company_profiles', 0);
    }

    public function test_profile_validation_applies_to_existing_profiles(): void
    {
        $employer = User::factory()->employer()->create();
        $update = route('employer.profile.update');
        $original = [
            'company_name' => 'PT Mitra Awal',
            'industry' => 'Manufaktur',
            'address' => 'Jalan Merdeka 15, Bandung',
        ];
        $this->actingAs($employer)->patch($update, $original)->assertRedirect();

        $this->patchJson($update, [
            'company_name' => str_repeat('a', 256),
            'industry' => '',
            'address' => str_repeat('b', 501),
        ])->assertUnprocessable()->assertJsonValidationErrors(['company_name', 'industry', 'address']);

        $this->assertDatabaseHas('company_profiles', ['user_id' => $employer->id, ...$original]);
    }

    public function test_company_profiles_are_scoped_to_the_current_employer(): void
    {
        $employer = User::factory()->employer()->create();
        $otherEmployer = User::factory()->employer()->create();
        $update = route('employer.profile.update');
        $otherProfile = [
            'company_name' => 'PT Perusahaan Lain',
            'industry' => 'Logistik',
            'address' => 'Jalan Lintas 10, Jakarta',
        ];
        $this->actingAs($otherEmployer)->patch($update, $otherProfile)->assertRedirect();

        $this->actingAs($employer)->get(route('employer.profile.edit', ['user_id' => $otherEmployer->id]))
            ->assertOk()->assertViewHas('profile', null)->assertDontSee($otherProfile['company_name']);

        $this->patch($update, [
            'company_name' => 'PT Perusahaan Sendiri',
            'industry' => 'Teknologi',
            'address' => 'Jalan Baru 7, Bandung',
            'user_id' => $otherEmployer->id,
            'role' => User::ROLE_JOB_SEEKER,
            'email' => 'new@example.com',
        ])->assertRedirect();

        $this->assertDatabaseHas('company_profiles', ['user_id' => $otherEmployer->id, ...$otherProfile]);
        $this->assertDatabaseHas('company_profiles', [
            'user_id' => $employer->id,
            'company_name' => 'PT Perusahaan Sendiri',
        ]);
        $this->assertDatabaseHas('users', [
            'id' => $employer->id,
            'role' => User::ROLE_EMPLOYER,
            'email' => $employer->email,
        ]);
    }

    public function test_failed_profile_write_preserves_the_input_and_the_saved_profile(): void
    {
        $employer = User::factory()->employer()->create();
        $edit = route('employer.profile.edit');
        $update = route('employer.profile.update');
        $original = [
            'company_name' => 'PT Mitra Awal',
            'industry' => 'Manufaktur',
            'address' => 'Jalan Merdeka 15, Bandung',
        ];
        $this->actingAs($employer)->patch($update, $original)->assertRedirect($edit);
        $this->get($edit)->assertOk();
        Log::spy();

        DB::unprepared(<<<'SQL'
            CREATE TRIGGER reject_company_profile_update
            BEFORE UPDATE ON company_profiles
            BEGIN
                SELECT RAISE(ABORT, 'test write failure');
            END
            SQL);

        $this->patch($update, [...$original, 'company_name' => 'PT Mitra Baru'])
            ->assertRedirect($edit)
            ->assertSessionHasErrors(['profile' => 'Profil perusahaan gagal disimpan. Silakan coba lagi.'])
            ->assertSessionHasInput('company_name', 'PT Mitra Baru')
            ->assertSessionMissing('status');

        $this->get($edit)->assertOk()->assertSee('Profil perusahaan gagal disimpan.')->assertSee('PT Mitra Baru');
        $this->assertDatabaseHas('company_profiles', ['user_id' => $employer->id, ...$original]);
    }

    public function test_unavailable_profile_can_report_a_read_failure(): void
    {
        $employer = User::factory()->employer()->create();
        Schema::drop('company_profiles');
        Log::spy();

        $this->actingAs($employer)->get(route('employer.profile.edit'))
            ->assertStatus(503)
            ->assertSee('Profil perusahaan belum dapat dimuat.')
            ->assertDontSee('Simpan Profil Perusahaan');
    }

    public function test_guests_and_job_seekers_cannot_read_or_update_company_profiles(): void
    {
        $edit = route('employer.profile.edit');
        $update = route('employer.profile.update');

        $this->get($edit)->assertRedirect(route('login'));
        $this->patch($update)->assertRedirect(route('login'));

        $this->actingAs(User::factory()->jobSeeker()->create())->get($edit)->assertForbidden();
        $this->patch($update)->assertForbidden();
        $this->assertDatabaseCount('company_profiles', 0);
    }

    public function test_employer_dashboard_shows_the_latest_profile_for_the_logged_in_company(): void
    {
        $employer = User::factory()->employer()->create();
        $otherEmployer = User::factory()->employer()->create();
        $this->actingAs($employer)->patch(route('employer.profile.update'), [
            'company_name' => 'PT Profil Terbaru',
            'industry' => 'Teknologi',
            'address' => 'Jalan Uji 10, Bandung',
        ])->assertRedirect();
        $this->actingAs($otherEmployer)->patch(route('employer.profile.update'), [
            'company_name' => 'PT Milik Akun Lain',
            'industry' => 'Logistik',
            'address' => 'Jalan Lain 20, Jakarta',
        ])->assertRedirect();

        $this->actingAs($employer)->get(route('dashboard.employer'))
            ->assertOk()->assertSee('PT Profil Terbaru')->assertDontSee('PT Milik Akun Lain');
    }
}
