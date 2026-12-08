<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\JobSeekerProfileDetail;
use App\Models\User;
use Exception;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class JobSeekerProfileDataDiriTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Kriteria Selesai: Data diri profil dapat ditampilkan dan dibaca kembali oleh pemilik akun.
     */
    public function test_job_seeker_can_view_own_personal_data(): void
    {
        $user = User::factory()->jobSeeker()->create([
            'name' => 'Dimas Pratama',
            'email' => 'dimas.pratama@example.test',
        ]);

        $response = $this->actingAs($user)->get(route('jobseeker.profile.edit'));

        $response->assertOk();
        $response->assertSee('Data Diri');
        $response->assertSee('value="Dimas Pratama"', false);
        $response->assertSee('dimas.pratama@example.test');
        $response->assertSee('Email akun tidak dapat diubah dari halaman ini.');
        $response->assertSee('Simpan Data Diri');
    }

    /**
     * Kriteria Selesai: Perubahan tersimpan dan dapat dibaca kembali.
     */
    public function test_job_seeker_can_successfully_update_and_read_back_personal_data(): void
    {
        $user = User::factory()->jobSeeker()->create([
            'name' => 'Nama Lama',
            'email' => 'pencari.kerja@example.test',
        ]);

        $response = $this->actingAs($user)
            ->followingRedirects()
            ->patch(route('jobseeker.profile.update'), [
                'name' => 'Nama Baru Yang Sah',
            ]);

        $response->assertOk();
        $response->assertSee('Profil berhasil diperbarui.');
        $response->assertSee('value="Nama Baru Yang Sah"', false);

        // Verifikasi langsung ke database
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Nama Baru Yang Sah',
            'email' => 'pencari.kerja@example.test',
            'role' => UserRole::JOB_SEEKER->value,
        ]);

        $user->refresh();
        $this->assertSame('Nama Baru Yang Sah', $user->name);
    }

    /**
     * Kriteria Selesai: Data wajib divalidasi.
     */
    public function test_personal_data_validation_requires_name(): void
    {
        $user = User::factory()->jobSeeker()->create(['name' => 'Nama Asli']);

        $response = $this->actingAs($user)->from(route('jobseeker.profile.edit'))
            ->patch(route('jobseeker.profile.update'), [
                'name' => '',
            ]);

        $response->assertRedirect(route('jobseeker.profile.edit'));
        $response->assertSessionHasErrors(['name']);

        $user->refresh();
        $this->assertSame('Nama Asli', $user->name);
    }

    /**
     * Kriteria Selesai: Format dasar divalidasi (whitespace dan batas karakter).
     */
    public function test_personal_data_validation_rejects_whitespace_or_too_long_name(): void
    {
        $user = User::factory()->jobSeeker()->create(['name' => 'Nama Asli']);

        // Whitespace only
        $resWhitespace = $this->actingAs($user)->from(route('jobseeker.profile.edit'))
            ->patch(route('jobseeker.profile.update'), [
                'name' => '    ',
            ]);
        $resWhitespace->assertSessionHasErrors(['name']);

        // Exceeds 255 chars
        $resLong = $this->actingAs($user)->from(route('jobseeker.profile.edit'))
            ->patch(route('jobseeker.profile.update'), [
                'name' => str_repeat('A', 256),
            ]);
        $resLong->assertSessionHasErrors(['name']);

        $user->refresh();
        $this->assertSame('Nama Asli', $user->name);
    }

    /**
     * Kriteria Selesai: Pengguna hanya dapat mengakses dan mengubah profilnya sendiri.
     */
    public function test_user_can_only_update_own_profile_and_cannot_modify_others(): void
    {
        $userA = User::factory()->jobSeeker()->create(['name' => 'User A']);
        $userB = User::factory()->jobSeeker()->create(['name' => 'User B']);

        // User A attempts to tamper with User B's record via injected payload
        $this->actingAs($userA)
            ->patch(route('jobseeker.profile.update'), [
                'name' => 'Nama Baru User A',
                'id' => $userB->id,
            ]);

        $userA->refresh();
        $userB->refresh();

        $this->assertSame('Nama Baru User A', $userA->name);
        $this->assertSame('User B', $userB->name);
    }

    /**
     * Kriteria Selesai: Tamu (guest) tidak dapat mengakses atau mengubah profil.
     */
    public function test_guest_cannot_access_or_update_personal_data(): void
    {
        $this->get(route('jobseeker.profile.edit'))
            ->assertRedirect(route('login'));

        $this->patch(route('jobseeker.profile.update'), ['name' => 'Hacker'])
            ->assertRedirect(route('login'));
    }

    /**
     * Kriteria Selesai: Peran lain (employer) tidak dapat mengakses atau mengubah profil pencari kerja.
     */
    public function test_employer_cannot_access_or_update_job_seeker_personal_data(): void
    {
        $employer = User::factory()->employer()->create(['name' => 'Perusahaan X']);

        $this->actingAs($employer)
            ->get(route('jobseeker.profile.edit'))
            ->assertForbidden();

        $this->actingAs($employer)
            ->patch(route('jobseeker.profile.update'), ['name' => 'Perusahaan Edit'])
            ->assertForbidden();

        $employer->refresh();
        $this->assertSame('Perusahaan X', $employer->name);
    }

    /**
     * Kriteria Selesai: Email dan peran akun tidak dapat dimanipulasi melalui form data diri.
     */
    public function test_personal_data_update_cannot_tamper_with_email_or_role(): void
    {
        $user = User::factory()->jobSeeker()->create([
            'name' => 'Nama Sebelum',
            'email' => 'tetap@example.test',
            'role' => UserRole::JOB_SEEKER->value,
        ]);

        $this->actingAs($user)->patch(route('jobseeker.profile.update'), [
            'name' => 'Nama Sesudah',
            'email' => 'berubah@example.test',
            'role' => UserRole::EMPLOYER->value,
        ]);

        $user->refresh();
        $this->assertSame('Nama Sesudah', $user->name);
        $this->assertSame('tetap@example.test', $user->email);
        $this->assertSame(UserRole::JOB_SEEKER->value, $user->role);
    }

    /**
     * Kriteria Selesai: Field tidak menduplikasi data pendidikan/pengalaman.
     */
    public function test_personal_data_update_does_not_modify_or_duplicate_education_and_experience(): void
    {
        $user = User::factory()->jobSeeker()->create(['name' => 'Nama User']);

        $detail = JobSeekerProfileDetail::create([
            'user_id' => $user->id,
            'education' => [['school' => 'SMK Mitra', 'program' => 'RPL']],
            'experience' => [['company' => 'PT Maju', 'position' => 'Junior Dev']],
            'skills' => [['name' => 'Laravel']],
        ]);

        $this->actingAs($user)->patch(route('jobseeker.profile.update'), [
            'name' => 'Nama User Baru',
            'education' => [['school' => 'Palsu']],
            'experience' => [['company' => 'Palsu']],
        ]);

        $user->refresh();
        $detail->refresh();

        $this->assertSame('Nama User Baru', $user->name);
        // Data pendidikan, pengalaman, dan keterampilan tetap utuh dan independen
        $this->assertSame([['school' => 'SMK Mitra', 'program' => 'RPL']], $detail->education);
        $this->assertSame([['company' => 'PT Maju', 'position' => 'Junior Dev']], $detail->experience);
        $this->assertSame([['name' => 'Laravel']], $detail->skills);
    }

    /**
     * Kriteria Selesai: Error penyimpanan memberi umpan balik yang jelas.
     */
    public function test_storage_error_provides_clear_feedback(): void
    {
        $user = User::factory()->jobSeeker()->create(['name' => 'User Normal']);

        // Mock DB transaction to simulate database failure
        DB::shouldReceive('transaction')
            ->once()
            ->andThrow(new Exception('Koneksi database terputus.'));

        $response = $this->actingAs($user)
            ->from(route('jobseeker.profile.edit'))
            ->patch(route('jobseeker.profile.update'), [
                'name' => 'Nama Gagal Simpan',
            ]);

        $response->assertRedirect(route('jobseeker.profile.edit'));
        $response->assertSessionHasErrors(['name' => 'Terjadi kesalahan saat menyimpan data diri. Silakan coba lagi.']);
        $response->assertSessionHasInput('name', 'Nama Gagal Simpan');
    }

    /**
     * Kriteria Selesai: Respons JSON API untuk integrasi client-side.
     */
    public function test_personal_data_update_supports_json_api(): void
    {
        $user = User::factory()->jobSeeker()->create(['name' => 'User JSON']);

        $response = $this->actingAs($user)->patchJson(route('jobseeker.profile.update'), [
            'name' => 'User JSON Terbarui',
        ]);

        $response->assertOk();
        $response->assertJson([
            'message' => 'Profil berhasil diperbarui.',
            'user' => [
                'id' => $user->id,
                'name' => 'User JSON Terbarui',
                'role' => UserRole::JOB_SEEKER->value,
            ],
        ]);
    }
}
