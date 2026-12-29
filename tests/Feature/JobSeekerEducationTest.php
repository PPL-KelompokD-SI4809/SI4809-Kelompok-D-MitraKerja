<?php

namespace Tests\Feature;

use App\Models\JobSeekerProfileDetail;
use App\Models\User;
use Exception;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class JobSeekerEducationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Kriteria Selesai: Kondisi data kosong ditampilkan dengan baik.
     */
    public function test_empty_education_state_is_displayed_cleanly(): void
    {
        $user = User::factory()->jobSeeker()->create();

        $response = $this->actingAs($user)->get(route('dashboard.job_seeker'));

        $response->assertOk();
        $response->assertSee('Riwayat Pendidikan');
        $response->assertDontSee('id="profile-education-title"', false);
        $response->assertSee('Tambah Riwayat Pendidikan');
        $response->assertSee('Simpan Riwayat Pendidikan');
    }

    /**
     * Kriteria Selesai: Pengguna dapat menambah dan memperbarui data pendidikan,
     * data terkait dengan profil pemilik dan dapat dibaca kembali.
     */
    public function test_job_seeker_can_add_update_and_read_back_education_entries(): void
    {
        $user = User::factory()->jobSeeker()->create();
        $editUrl = route('dashboard.job_seeker');
        $updateUrl = route('jobseeker.profile.section', 'education');

        // 1. Tambah 2 entri riwayat pendidikan
        $initialEntries = [
            ['school' => 'SMA Negeri 1 Bandung', 'program' => 'IPA'],
            ['school' => 'Telkom University', 'program' => 'S1 Sistem Informasi'],
        ];

        $this->actingAs($user)
            ->patch($updateUrl, ['items' => $initialEntries])
            ->assertRedirect($editUrl.'#profile-education')
            ->assertSessionHas('profile_detail_status.education', 'Riwayat Pendidikan berhasil disimpan.');

        $detail = $user->jobSeekerProfileDetail()->sole();
        $this->assertSame($user->id, $detail->user_id);
        $this->assertTrue($detail->user->is($user));
        $this->assertSame($initialEntries, $detail->education);

        // Baca kembali di halaman profil
        $this->get($editUrl)
            ->assertOk()
            ->assertSee('SMA Negeri 1 Bandung')
            ->assertSee('IPA')
            ->assertSee('Telkom University')
            ->assertSee('S1 Sistem Informasi');

        // 2. Perbarui data pendidikan (ubah entri dan tambah entri baru)
        $updatedEntries = [
            ['school' => 'Telkom University', 'program' => 'S1 Sistem Informasi (Cum Laude)'],
            ['school' => 'Institut Teknologi Bandung', 'program' => 'S2 Informatika'],
        ];

        $this->patch($updateUrl, ['items' => $updatedEntries])
            ->assertRedirect($editUrl.'#profile-education')
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('job_seeker_profile_details', 1);
        $this->assertSame($updatedEntries, $detail->fresh()->education);

        $this->get($editUrl)
            ->assertOk()
            ->assertSee('S1 Sistem Informasi (Cum Laude)')
            ->assertSee('Institut Teknologi Bandung')
            ->assertDontSee('SMA Negeri 1 Bandung');

        // 3. Hapus seluruh entri dan pastikan kembali ke kondisi kosong
        $this->patch($updateUrl, [])
            ->assertRedirect($editUrl.'#profile-education')
            ->assertSessionHasNoErrors();

        $this->assertSame([], $detail->fresh()->education);
        $this->get($editUrl)
            ->assertOk()
            ->assertDontSee('id="profile-education-title"', false)
            ->assertSee('Tambah Riwayat Pendidikan');
    }

    /**
     * Kriteria Selesai: Field pendidikan disepakati dan divalidasi.
     */
    public function test_education_validation_enforces_required_fields_format_and_limits(): void
    {
        $user = User::factory()->jobSeeker()->create();
        $editUrl = route('dashboard.job_seeker');
        $updateUrl = route('jobseeker.profile.section', 'education');

        // 1. Field wajib kosong atau hanya spasi
        $this->actingAs($user)->from($editUrl)
            ->patch($updateUrl, [
                'items' => [
                    ['school' => '   ', 'program' => ''],
                ],
            ])
            ->assertRedirect($editUrl)
            ->assertSessionHasErrorsIn('education', ['items.0.school', 'items.0.program']);

        // 2. Melebihi batas karakter (160)
        $this->from($editUrl)
            ->patch($updateUrl, [
                'items' => [
                    ['school' => str_repeat('A', 161), 'program' => str_repeat('B', 161)],
                ],
            ])
            ->assertRedirect($editUrl)
            ->assertSessionHasErrorsIn('education', ['items.0.school', 'items.0.program']);

        // 3. Field asing / tidak disepakati ditolak oleh rule array:school,program
        $this->from($editUrl)
            ->patch($updateUrl, [
                'items' => [
                    ['school' => 'Universitas X', 'program' => 'TI', 'user_id' => 999],
                ],
            ])
            ->assertRedirect($editUrl)
            ->assertSessionHasErrorsIn('education', ['items.0']);

        // 4. Melebihi batas 30 entri
        $tooMany = array_fill(0, 31, ['school' => 'Universitas', 'program' => 'Informatika']);
        $this->from($editUrl)
            ->patch($updateUrl, ['items' => $tooMany])
            ->assertRedirect($editUrl)
            ->assertSessionHasErrorsIn('education', ['items']);

        $this->assertDatabaseCount('job_seeker_profile_details', 0);
    }

    /**
     * Kriteria Selesai: Pengguna tidak dapat mengubah data pendidikan milik akun lain.
     */
    public function test_users_cannot_modify_another_accounts_education_data(): void
    {
        $owner = User::factory()->jobSeeker()->create();
        $attacker = User::factory()->jobSeeker()->create();

        $ownerEducation = [['school' => 'Universitas Pemilik', 'program' => 'Teknik Elektro']];
        JobSeekerProfileDetail::create([
            'user_id' => $owner->id,
            'education' => $ownerEducation,
        ]);

        // Attacker mencoba menyimpan dengan payload user_id milik owner
        $this->actingAs($attacker)
            ->patch(route('jobseeker.profile.section', 'education'), [
                'user_id' => $owner->id,
                'items' => [['school' => 'Universitas Penyerang', 'program' => 'Hacking']],
            ])
            ->assertRedirect(route('dashboard.job_seeker').'#profile-education');

        // Data milik owner tetap utuh dan tidak berubah
        $this->assertSame($ownerEducation, $owner->jobSeekerProfileDetail()->first()->education);

        // Data milik attacker tersimpan di profilnya sendiri
        $this->assertSame(
            [['school' => 'Universitas Penyerang', 'program' => 'Hacking']],
            $attacker->jobSeekerProfileDetail()->first()->education
        );
    }

    /**
     * Kriteria Selesai: Guest dan Employer tidak dapat mengakses atau mengubah data pendidikan pencari kerja.
     */
    public function test_guest_and_employer_cannot_manage_job_seeker_education(): void
    {
        $updateUrl = route('jobseeker.profile.section', 'education');
        $payload = ['items' => [['school' => 'Univ', 'program' => 'TI']]];

        $this->patch($updateUrl, $payload)->assertRedirect(route('login'));

        $employer = User::factory()->employer()->create();
        $this->actingAs($employer)
            ->patch($updateUrl, $payload)
            ->assertForbidden();

        $this->assertDatabaseCount('job_seeker_profile_details', 0);
    }

    /**
     * Kriteria Selesai: Pembaruan pendidikan tidak menghapus/menimpa data bagian profil lain.
     */
    public function test_updating_education_preserves_experience_skills_and_cv(): void
    {
        $user = User::factory()->jobSeeker()->create();

        JobSeekerProfileDetail::create([
            'user_id' => $user->id,
            'experience' => [['company' => 'PT Sukses', 'position' => 'Backend Dev']],
            'skills' => [['name' => 'PHP']],
            'cv_path' => 'job-seeker-cvs/'.$user->id.'/cv.pdf',
        ]);

        $this->actingAs($user)
            ->patch(route('jobseeker.profile.section', 'education'), [
                'items' => [['school' => 'Politeknik Bandung', 'program' => 'D4 Teknik Informatika']],
            ])
            ->assertRedirect(route('dashboard.job_seeker').'#profile-education');

        $detail = $user->jobSeekerProfileDetail()->sole();
        $this->assertSame([['school' => 'Politeknik Bandung', 'program' => 'D4 Teknik Informatika']], $detail->education);
        $this->assertSame([['company' => 'PT Sukses', 'position' => 'Backend Dev']], $detail->experience);
        $this->assertSame([['name' => 'PHP']], $detail->skills);
        $this->assertSame('job-seeker-cvs/'.$user->id.'/cv.pdf', $detail->cv_path);
    }

    /**
     * Error penyimpanan database memberi umpan balik yang jelas dan tidak crash.
     */
    public function test_storage_failure_returns_clear_feedback_and_preserves_input(): void
    {
        $user = User::factory()->jobSeeker()->create();

        DB::shouldReceive('transaction')
            ->once()
            ->andThrow(new Exception('Simulated DB failure'));

        $response = $this->actingAs($user)
            ->from(route('dashboard.job_seeker'))
            ->patch(route('jobseeker.profile.section', 'education'), [
                'items' => [['school' => 'Universitas Gagal', 'program' => 'Sistem Informasi']],
            ]);

        $response->assertRedirect(route('dashboard.job_seeker').'#profile-education');
        $response->assertSessionHasErrorsIn('education', ['items' => 'Riwayat Pendidikan gagal disimpan. Silakan coba lagi.']);
        $response->assertSessionHasInput('items.0.school', 'Universitas Gagal');
    }

    /**
     * Kondisi ketika tabel detail belum dimigrasi tetap tampil aman.
     */
    public function test_profile_handles_missing_detail_table_gracefully(): void
    {
        Schema::drop('job_seeker_profile_details');

        $user = User::factory()->jobSeeker()->create();

        $this->actingAs($user)
            ->get(route('dashboard.job_seeker'))
            ->assertOk()
            ->assertSee('Edit Profil')
            ->assertDontSee('data-section-panel="education"', false);
    }

    /**
     * Mendukung respons JSON API untuk integrasi asinkron.
     */
    public function test_education_update_supports_json_api(): void
    {
        $user = User::factory()->jobSeeker()->create();
        $entries = [['school' => 'Universitas API', 'program' => 'Ilmu Komputer']];

        $this->actingAs($user)
            ->patchJson(route('jobseeker.profile.section', 'education'), ['items' => $entries])
            ->assertOk()
            ->assertJson([
                'message' => 'Riwayat Pendidikan berhasil disimpan.',
                'education' => $entries,
            ]);
    }
}
