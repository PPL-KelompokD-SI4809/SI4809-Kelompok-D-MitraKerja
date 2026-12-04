<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CompanyProfileFormTest extends TestCase
{
    use RefreshDatabase;

    public function test_company_profile_form_renders_required_markers_and_skips_unrelated_forms(): void
    {
        $employer = User::factory()->employer()->create();

        $response = $this->actingAs($employer)->get(route('employer.profile.edit'));

        $response->assertOk();
        $response->assertSee('Profil Perusahaan');
        $response->assertSee('Data Perusahaan');
        $response->assertSee('Kolom bertanda');
        $response->assertSee('wajib diisi');
        $response->assertSee('Nama perusahaan');
        $response->assertSee('Bidang usaha');
        $response->assertSee('Alamat perusahaan');
        $response->assertSee('Email perusahaan');
        $response->assertSee('Nomor telepon');
        $response->assertSee('Situs web');
        $response->assertSee('Deskripsi perusahaan');
        $response->assertSee('Simpan Profil Perusahaan');
        $response->assertSee('action="'.route('employer.profile.update').'"', false);

        // Pastikan tidak mencakup form registrasi akun atau form pengajuan lowongan
        $response->assertDontSee('Buat Akun Perusahaan');
        $response->assertDontSee('Konfirmasi kata sandi');
        $response->assertDontSee('Ajukan Lowongan');
        $response->assertDontSee('Pasang Lowongan');
    }

    public function test_empty_required_fields_return_validation_errors_near_inputs_without_saving(): void
    {
        $employer = User::factory()->employer()->create();
        $edit = route('employer.profile.edit');

        $response = $this->actingAs($employer)->from($edit)->patch(route('employer.profile.update'), [
            'company_name' => '   ',
            'industry' => '',
            'address' => '   ',
        ]);

        $response->assertRedirect($edit);
        $response->assertSessionHasErrors(['company_name', 'industry', 'address']);
        $this->assertDatabaseCount('company_profiles', 0);

        $page = $this->get($edit);
        $page->assertOk();
        $page->assertSee('id="company_name-error"', false);
        $page->assertSee('id="industry-error"', false);
        $page->assertSee('id="address-error"', false);
        $page->assertSee('aria-invalid="true"', false);
    }

    public function test_invalid_contact_formats_return_specific_errors_and_preserve_inputs(): void
    {
        $employer = User::factory()->employer()->create();
        $edit = route('employer.profile.edit');

        $response = $this->actingAs($employer)->from($edit)->patch(route('employer.profile.update'), [
            'company_name' => 'PT Mitra Valid',
            'industry' => 'Teknologi',
            'address' => 'Jl. Asia Afrika No. 8, Bandung',
            'contact_email' => 'bukan-email',
            'phone' => 'abc',
            'website' => 'contoh.co.id',
        ]);

        $response->assertRedirect($edit);
        $response->assertSessionHasErrors(['contact_email', 'phone', 'website']);
        $response->assertSessionHasInput('company_name', 'PT Mitra Valid');
        $this->assertDatabaseCount('company_profiles', 0);

        $page = $this->get($edit);
        $page->assertOk();
        $page->assertSee('PT Mitra Valid');
        $page->assertSee('id="contact_email-error"', false);
        $page->assertSee('id="phone-error"', false);
        $page->assertSee('id="website-error"', false);
    }

    public function test_saving_valid_profile_persists_via_skm38_and_prefills_on_reopen_and_partial_edit(): void
    {
        $employer = User::factory()->employer()->create();
        $edit = route('employer.profile.edit');
        $update = route('employer.profile.update');

        $initialPayload = [
            'company_name' => 'PT Mitra Karya',
            'industry' => 'Perdagangan',
            'address' => 'Jl. Sudirman No. 1, Jakarta',
            'contact_email' => 'kontak@mitrakarya.co.id',
            'phone' => '081234567890',
            'website' => 'https://mitrakarya.co.id',
            'description' => 'Perusahaan distribusi nasional.',
        ];

        $this->actingAs($employer)->patch($update, $initialPayload)
            ->assertRedirect($edit)
            ->assertSessionHas('status', 'Profil perusahaan berhasil disimpan.');

        // Buka ulang form -> nilai lama terisi
        $reopen = $this->get($edit);
        $reopen->assertOk();
        $reopen->assertSee('Profil perusahaan berhasil disimpan.');
        $reopen->assertSee('PT Mitra Karya');
        $reopen->assertSee('081234567890');
        $reopen->assertSee('https://mitrakarya.co.id');

        // Edit sebagian data (ubah industri & telepon dengan +62)
        $updatedPayload = [
            ...$initialPayload,
            'industry' => 'Teknologi & Perdagangan',
            'phone' => '+6281234567890',
        ];

        $this->patch($update, $updatedPayload)
            ->assertRedirect($edit)
            ->assertSessionHas('status', 'Profil perusahaan berhasil disimpan.');

        $afterEdit = $this->get($edit);
        $afterEdit->assertOk();
        $afterEdit->assertSee('Teknologi &amp; Perdagangan', false);
        $afterEdit->assertSee('+6281234567890');
    }

    public function test_ajax_fetch_contract_returns_422_json_on_validation_error_and_redirect_on_success(): void
    {
        $employer = User::factory()->employer()->create();
        $update = route('employer.profile.update');

        // Simulasi header yang dikirim fetch() form SKM-47
        $headers = [
            'X-Requested-With' => 'XMLHttpRequest',
            'Accept' => 'application/json, text/html',
        ];

        $this->actingAs($employer)->patch($update, [
            'company_name' => '',
            'industry' => '',
            'address' => '',
        ], $headers)->assertUnprocessable()
            ->assertJsonValidationErrors(['company_name', 'industry', 'address']);

        $this->followingRedirects()
            ->patch($update, [
                'company_name' => 'PT Fetch Sukses',
                'industry' => 'Logistik',
                'address' => 'Jl. Pelabuhan No. 5, Surabaya',
            ], $headers)
            ->assertOk()
            ->assertSee('id="company-profile-status"', false)
            ->assertSee('Profil perusahaan berhasil disimpan.')
            ->assertSee('PT Fetch Sukses');
    }

    public function test_server_write_and_read_failures_render_friendly_error_and_preserve_input(): void
    {
        $employer = User::factory()->employer()->create();
        $edit = route('employer.profile.edit');
        $update = route('employer.profile.update');

        $original = [
            'company_name' => 'PT Awal Aman',
            'industry' => 'Manufaktur',
            'address' => 'Jl. Industri No. 2, Bekasi',
        ];

        $this->actingAs($employer)->patch($update, $original)->assertRedirect($edit);

        Log::spy();
        DB::unprepared(<<<'SQL'
            CREATE TRIGGER reject_company_profile_update_skm47
            BEFORE UPDATE ON company_profiles
            BEGIN
                SELECT RAISE(ABORT, 'simulated db error');
            END
            SQL);

        $this->followingRedirects()->patch($update, [
            ...$original,
            'company_name' => 'PT Input Tidak Hilang',
        ])->assertOk()
            ->assertSee('id="company-profile-error"', false)
            ->assertSee('Profil perusahaan gagal disimpan. Silakan coba lagi.')
            ->assertSee('PT Input Tidak Hilang');

        Schema::drop('company_profiles');
        $this->get($edit)
            ->assertStatus(503)
            ->assertSee('Profil perusahaan belum dapat dimuat. Silakan coba lagi.')
            ->assertSee('Muat Ulang Profil');
    }
}
