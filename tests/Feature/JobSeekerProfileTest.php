<?php

namespace Tests\Feature;

use App\Models\JobSeekerProfileDetail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class JobSeekerProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_profile_shortcuts_open_editors_and_save_to_the_existing_profile(): void
    {
        Storage::fake('local');
        $user = User::factory()->jobSeeker()->create(['name' => 'Pencari Kerja Uji']);
        $home = route('home');
        $return = $home.'#lengkapi-profil';
        $this->get($home)->assertOk()->assertSee('Contoh profil')->assertSee('landing-profile-placeholder', false)
            ->assertDontSeeText('Dewi Anggraini')->assertDontSee('landing-profile-avatar.webp', false)
            ->assertDontSee('data-profile-intro-dialog', false);

        $this->actingAs($user)->get($home)->assertOk()
            ->assertSeeText('Pencari Kerja Uji')->assertDontSeeText('Dewi Anggraini')
            ->assertDontSee('landing-profile-placeholder', false)
            ->assertSee('data-intro-target="intro"', false)
            ->assertSee('data-section-open="experience"', false)
            ->assertSee('data-section-open="cv"', false);

        $this->from($home)->patch(route('jobseeker.profile.update'), [
            'profile_editor' => 'dashboard-intro', 'profile_origin' => 'home', 'name' => '',
        ])->assertRedirect($home)->assertSessionHasErrors('name');
        $this->get($home)->assertSee('data-open-panel="intro"', false);

        $this->patch(route('jobseeker.profile.update'), [
            'profile_editor' => 'dashboard-intro', 'profile_origin' => 'home', 'name' => 'Nama Baru',
            'headline' => 'Analis Sistem Junior',
            'residence_details' => ['district' => 'Rancaekek', 'city' => 'Kabupaten Bandung', 'province' => 'Jawa Barat'],
        ])->assertRedirect($return)->assertSessionHasNoErrors();

        $this->patch(route('jobseeker.profile.section', 'experience'), [
            'profile_editor' => 'dashboard-sections', 'profile_origin' => 'home',
            'items' => [['position' => 'Analis Sistem', 'company' => 'PT Cakrawala']],
        ])->assertRedirect($return)->assertSessionHasNoErrors();

        $this->patch(route('jobseeker.profile.section', 'education'), [
            'items' => [['school' => 'Universitas Contoh', 'program' => 'Sistem Informasi']],
        ])->assertRedirect(route('dashboard.job_seeker').'#profile-education')->assertSessionHasNoErrors();

        $this->post(route('jobseeker.profile.photo.store'), [
            'from' => 'home',
            'photo' => UploadedFile::fake()->createWithContent('foto.png', base64_decode(
                'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+j5CgAAAAASUVORK5CYII='
            )),
        ])->assertRedirect($return);

        $this->actingAs($user->fresh());
        $photo = 'src="'.route('jobseeker.profile.photo.show').'"';
        $this->get($home)->assertOk()->assertSeeText('Nama Baru')->assertSee($photo, false)
            ->assertSeeText('Analis Sistem Junior')
            ->assertDontSeeText('Rancaekek, Kabupaten Bandung, Jawa Barat, Indonesia')
            ->assertDontSeeText('PT Cakrawala');
        $this->get(route('dashboard.job_seeker'))->assertOk()->assertSeeText('Nama Baru')->assertSee($photo, false)
            ->assertSeeInOrder([
                'Rancaekek, Kabupaten Bandung, Jawa Barat, Indonesia',
                'Analis Sistem',
                'PT Cakrawala',
                'Universitas Contoh',
            ]);
    }

    public function test_job_seeker_can_switch_between_navbar_pages(): void
    {
        $this->actingAs(User::factory()->jobSeeker()->create());

        $this->get(route('dashboard.job_seeker'))->assertOk()
            ->assertDontSee('href="'.route('jobseeker.jaringan').'"', false)
            ->assertDontSee('href="'.route('jobseeker.pesan').'"', false)
            ->assertDontSeeText('Untuk Perusahaan')
            ->assertSee('action="'.route('logout').'"', false);

        $url = route('jobseeker.notifikasi');
        $this->get($url)->assertOk()->assertViewHas('title', 'Notifikasi')
            ->assertSee('href="'.$url.'"', false)
            ->assertSee('aria-current="page"', false)
            ->assertSee('Kembali ke profil');
    }

    public function test_dashboard_opens_profile_modals_with_current_data(): void
    {
        $user = User::factory()->jobSeeker()->create(['name' => 'Nama Awal']);

        $this->actingAs($user)->get(route('dashboard.job_seeker'))
            ->assertOk()->assertSee('Lengkapi Profil')->assertSee(route('dashboard.job_seeker'), false)
            ->assertSee('href="'.route('dashboard.job_seeker', ['edit' => 'intro']).'"', false)
            ->assertSee('aria-label="Edit data profil"', false)
            ->assertSeeInOrder([
                'Informasi Utama', 'Tambah Preferensi Kerja', 'Tambah Keterampilan', 'Tambah Pengalaman Kerja', 'Tambah Riwayat Pendidikan',
                'Pendukung Profil', 'Tambah Sertifikasi & Pelatihan', 'Tambah Proyek & Portofolio', 'Tambah Bahasa', 'Tambah Organisasi & Relawan',
                'Dokumen Lamaran', 'Tambah CV',
            ])
            ->assertSee('data-section-supporting open', false)
            ->assertDontSee('data-profile-saved-section', false);

        $this->get(route('jobseeker.profile.edit'))
            ->assertRedirect(route('dashboard.job_seeker', ['edit' => 'choose']));
        $this->get(route('dashboard.job_seeker', ['edit' => 'intro']))
            ->assertOk()
            ->assertSee('data-open-panel="intro"', false)
            ->assertSee('value="Nama Awal"', false)
            ->assertSee($user->email)
            ->assertSee('Belum ada CV yang diunggah.')
            ->assertSee('type="file"', false);
    }

    public function test_dashboard_sections_keep_existing_entries_and_display_in_picker_order(): void
    {
        $user = User::factory()->jobSeeker()->create();
        $dashboard = route('dashboard.job_seeker');
        $detail = JobSeekerProfileDetail::saveFor($user, [
            'skills' => [['name' => 'SQL']],
            'education' => [['school' => 'Politeknik Bandung', 'program' => 'Statistika']],
            'experience' => [['company' => 'PT Contoh', 'position' => 'Analis']],
            'job_preferences' => ['position' => 'Analis Data'],
        ]);

        $this->actingAs($user)->from($dashboard)->patch(route('jobseeker.profile.section', 'skills'), [
            'profile_editor' => 'dashboard-sections',
            'items' => [['name' => 'Analisis Data', 'level' => 'Mahir']],
        ])->assertRedirect($dashboard.'#profile-skills');

        $this->assertSame([['name' => 'SQL'], ['name' => 'Analisis Data', 'level' => 'Mahir']], $detail->fresh()->skills);
        $this->get($dashboard)->assertOk()->assertSeeInOrder([
            'id="profile-preferences"',
            'id="profile-skills"',
            'id="profile-experience"',
            'id="profile-education"',
        ], false)->assertSeeTextInOrder(['Tingkat belum diisi', 'SQL', 'Mahir', 'Analisis Data']);

        $this->patchJson(route('jobseeker.profile.section', 'skills'), [
            'items' => [['name' => 'SQL', 'level' => 'Di luar pilihan']],
        ])->assertUnprocessable()->assertJsonValidationErrors('items.0.level');
    }

    public function test_invalid_dashboard_entry_reopens_its_form_with_validation_errors(): void
    {
        $user = User::factory()->jobSeeker()->create();
        $dashboard = route('dashboard.job_seeker');

        $this->actingAs($user)->from($dashboard)->patch(route('jobseeker.profile.section', 'experience'), [
            'profile_editor' => 'dashboard-sections',
            'items' => [['company' => 'PT Contoh', 'position' => '']],
        ])->assertRedirect($dashboard)->assertSessionHasErrorsIn('experience', 'items.0.position');

        $this->get($dashboard)->assertOk()
            ->assertSee('data-open-panel="experience"', false)
            ->assertSee('value="PT Contoh"', false);
    }

    public function test_supporting_sections_save_matching_fields_and_render_in_picker_order(): void
    {
        $user = User::factory()->jobSeeker()->create();
        $detail = JobSeekerProfileDetail::saveFor($user, ['skills' => [['name' => 'SQL']]]);
        $dashboard = route('dashboard.job_seeker');
        $entries = [
            'activities' => ['name' => 'Komunitas Data', 'role' => 'Mentor', 'activity_type' => 'volunteer', 'started_month' => '2024-01', 'ended_month' => '2024-04', 'description' => 'Mengajar analisis dasar.'],
            'languages' => ['language_code' => 'en', 'level' => 'Mahir'],
            'projects' => ['name' => 'Dasbor Statistik', 'role' => 'Pengembang', 'skills' => ['SQL'], 'year' => '2024', 'url' => 'https://example.test/project', 'description' => 'Membuat ringkasan survei.'],
            'certifications' => ['name' => 'Analitik Data', 'issuer' => 'BLK', 'credential_type' => 'training', 'year' => 2023, 'url' => 'https://example.test/certificate'],
        ];

        $this->actingAs($user)->from($dashboard);

        foreach ($entries as $section => $entry) {
            $this->patch(route('jobseeker.profile.section', $section), [
                'profile_editor' => 'dashboard-sections',
                'items' => [$entry],
            ])->assertRedirect($dashboard.'#profile-'.$section)->assertSessionHasNoErrors();
        }

        $detail->refresh();
        $this->assertSame($entries['activities'], $detail->activities[0]);
        $this->assertSame($entries['languages'], $detail->languages[0]);
        $this->assertSame(['SQL'], $detail->projects[0]['skills']);
        $this->assertSame(2024, $detail->projects[0]['year']);
        $this->assertSame($entries['certifications'], $detail->certifications[0]);

        $this->get($dashboard)->assertOk()->assertSeeInOrder([
            'id="profile-certifications"', 'id="profile-projects"', 'id="profile-languages"', 'id="profile-activities"',
        ], false)->assertSeeTextInOrder([
            'Analitik Data', 'Pelatihan', 'BLK', 'Tahun diperoleh', '2023', 'Buka bukti',
            'Dasbor Statistik', 'Pengembang', '2024', 'Membuat ringkasan survei.', 'Keterampilan yang digunakan', 'SQL', 'Buka portofolio',
            'Bahasa Inggris', 'Mahir', 'Komunitas Data', 'Relawan', 'Mentor', 'Jan 2024', 'Apr 2024', 'Mengajar analisis dasar.',
        ]);
    }

    public function test_supporting_profile_rejects_invalid_periods_and_unlinked_project_skills(): void
    {
        $user = User::factory()->jobSeeker()->create();
        $this->actingAs($user);

        $this->patchJson(route('jobseeker.profile.section', 'activities'), ['items' => [[
            'name' => 'Komunitas Data', 'role' => 'Mentor', 'activity_type' => 'volunteer',
            'started_month' => '2024-03', 'ended_month' => '2024-01',
        ]]])->assertUnprocessable()->assertJsonValidationErrors('items.0.ended_month');

        $this->patchJson(route('jobseeker.profile.section', 'projects'), ['items' => [[
            'name' => 'Dasbor Statistik', 'skills' => ['SQL'], 'url' => 'ftp://example.test/project',
        ]]])->assertUnprocessable()->assertJsonValidationErrors(['items.0.skills.0', 'items.0.url']);
    }

    public function test_dashboard_stays_available_before_application_status_migration(): void
    {
        $user = User::factory()->jobSeeker()->create();

        $this->actingAs($user)->get(route('dashboard.job_seeker'))
            ->assertOk()
            ->assertSee('Status Lamaran Saya');

        Schema::table('job_applications', fn ($table) => $table->dropColumn(['status_updated_at', 'candidate_note']));

        $this->get(route('dashboard.job_seeker'))
            ->assertOk()
            ->assertSee('Lengkapi Profil')
            ->assertDontSee('Status Lamaran Saya');
    }

    public function test_career_sections_save_independently_and_display_for_their_owner(): void
    {
        $user = User::factory()->jobSeeker()->create();
        $edit = route('dashboard.job_seeker');
        $this->actingAs($user)->patch(route('jobseeker.profile.update'), [
            'name' => $user->name,
            'headline' => 'Junior Data Analyst',
            'residence' => 'Bandung',
        ])->assertRedirect($edit);

        $this->patch(route('jobseeker.profile.about'), [
            'about' => 'Terbiasa mengolah data survei menjadi laporan.',
        ])->assertRedirect($edit.'#profile-about');

        $preferences = [
            'position' => 'Analis Data',
            'location' => 'Jakarta',
            'employment_types' => ['Penuh waktu', 'Magang'],
            'work_arrangements' => ['Hybrid', 'Remote'],
        ];
        $preferencesUrl = route('jobseeker.profile.preferences');
        $this->patch($preferencesUrl, $preferences)->assertRedirect($edit.'#profile-preferences');

        $detail = $user->jobSeekerProfileDetail()->sole();
        $this->assertSame($preferences, $detail->job_preferences);
        $this->get($edit)->assertOk()
            ->assertSee('Terbiasa mengolah data survei menjadi laporan.')
            ->assertSee('Analis Data')->assertSee('Jakarta');
        $this->get(route('dashboard.job_seeker'))->assertOk()
            ->assertSeeTextInOrder([
                'Junior Data Analyst', 'Terbiasa mengolah data survei menjadi laporan.', 'Bandung',
                'Posisi yang diminati', 'Analis Data', 'Kota tujuan', 'Jakarta',
                'Tipe pekerjaan', 'Penuh waktu', 'Magang', 'Sistem kerja', 'Hybrid', 'Remote',
            ]);
        $this->actingAs(User::factory()->jobSeeker()->create())->get($edit)->assertOk()
            ->assertDontSee('Terbiasa mengolah data survei menjadi laporan.')->assertDontSee('Junior Data Analyst');

        $this->actingAs($user)->patch($preferencesUrl, [
            'position' => null,
            'location' => 'Bandung Raya',
        ])->assertRedirect($edit.'#profile-preferences');
        $this->get(route('dashboard.job_seeker'))->assertOk()
            ->assertSee('data-preference-value="location"', false)
            ->assertSee('Bandung Raya')
            ->assertDontSee('data-preference-value="position"', false)
            ->assertDontSee('data-preference-value="employment_types"', false)
            ->assertDontSee('data-preference-value="work_arrangements"', false);

        $this->patch($preferencesUrl, [
            'position' => null,
            'location' => null,
        ])->assertRedirect($edit.'#profile-preferences');
        $detail->refresh();
        $this->assertNull($detail->job_preferences);
        $this->assertSame('Terbiasa mengolah data survei menjadi laporan.', $detail->about);
        $this->assertSame('Junior Data Analyst', $detail->headline);
    }

    public function test_career_sections_reject_invalid_preferences_and_unauthorized_requests(): void
    {
        $about = route('jobseeker.profile.about');
        $preferences = route('jobseeker.profile.preferences');
        $this->patch($about, ['about' => 'Ringkasan'])->assertRedirect(route('login'));
        $this->actingAs(User::factory()->employer()->create())->patch($preferences)->assertForbidden();

        $this->actingAs(User::factory()->jobSeeker()->create())
            ->from(route('dashboard.job_seeker'))
            ->patch($preferences, [
                'position' => 'Analis Data',
                'location' => '',
                'employment_types' => ['Jenis tidak tersedia'],
                'work_arrangements' => ['Remote', 'Remote'],
            ])->assertSessionHasErrorsIn('preferences', ['employment_types.0', 'work_arrangements.1']);
        $this->assertDatabaseCount('job_seeker_profile_details', 0);
    }

    public function test_structured_residence_is_validated_and_replaces_the_legacy_label(): void
    {
        $user = User::factory()->jobSeeker()->create();
        $update = route('jobseeker.profile.update');
        $edit = route('dashboard.job_seeker');
        $dashboard = route('dashboard.job_seeker');

        $this->actingAs($user)->patch($update, ['name' => $user->name, 'residence' => 'Domisili lama'])
            ->assertRedirect($edit);
        $this->patch($update, ['name' => $user->name, 'residence_details' => ['city' => null, 'province' => null]])
            ->assertRedirect($edit);
        $this->get($edit)->assertOk()->assertSee('Domisili lama')->assertSee($user->email);
        $this->get($dashboard)->assertOk()->assertSee('Domisili lama')
            ->assertSeeInOrder(['id="profile-intro-dialog"', 'data-intro-panel="contact"', $user->email], false);

        $this->from($edit)->patch($update, [
            'name' => $user->name,
            'residence_details' => ['district' => 'Rancaekek', 'postal_code' => '4039A'],
        ])->assertSessionHasErrors(['residence_details.province', 'residence_details.city', 'residence_details.postal_code']);
        $this->get($edit)->assertSee('Isi provinsi untuk melengkapi domisili.')->assertSee('value="Rancaekek"', false);
        $this->get($dashboard)->assertSee('Domisili lama');

        $location = ['province' => 'Jawa Barat', 'city' => 'Kabupaten Bandung', 'district' => 'Rancaekek', 'postal_code' => '40394'];
        $this->patch($update, ['name' => $user->name, 'residence_details' => $location])->assertRedirect($edit);
        $this->assertSame($location, $user->jobSeekerProfileDetail()->sole()->residence_details);
        $this->get($dashboard)->assertSee('Rancaekek, Kabupaten Bandung, Jawa Barat, Indonesia')
            ->assertDontSee('Domisili lama')->assertDontSeeText('40394');
        $this->patch($update, ['name' => $user->name, 'residence_details' => ['province' => null, 'city' => null]])
            ->assertRedirect($edit);
        $this->get($dashboard)->assertDontSeeText('Kabupaten Bandung');
    }

    public function test_dashboard_intro_and_contact_forms_save_separately(): void
    {
        $user = User::factory()->jobSeeker()->create();
        $dashboard = route('dashboard.job_seeker');
        $contactRoute = route('jobseeker.profile.contact');

        $this->patch($contactRoute, [])->assertRedirect(route('login'));
        $this->actingAs(User::factory()->employer()->create())->patch($contactRoute, [])->assertForbidden();

        $this->actingAs($user)->from($dashboard)->patch(route('jobseeker.profile.update'), [
            'name' => '',
            'profile_editor' => 'dashboard-intro',
        ])->assertRedirect($dashboard)->assertSessionHasErrors('name');
        $this->get($dashboard)->assertSee('data-open-panel="intro"', false);

        $this->patch(route('jobseeker.profile.update'), [
            'name' => $user->name,
            'about' => 'Ringkasan dari modal',
            'profile_editor' => 'dashboard-intro',
        ])->assertRedirect($dashboard);

        $this->from($dashboard)->patch($contactRoute, ['contact_website' => 'example.test'])
            ->assertRedirect($dashboard)->assertSessionHasErrorsIn('contact', 'contact_website');
        $this->get($dashboard)->assertSee('data-open-panel="contact"', false);

        $contact = [
            'contact_website' => 'https://example.test/portfolio',
            'contact_phone' => '+62 81234567890',
            'contact_phone_type' => 'Ponsel',
            'contact_address' => 'Alamat uji',
        ];
        $this->patch($contactRoute, $contact)->assertRedirect($dashboard)->assertSessionHasNoErrors();
        $profile = $user->jobSeekerProfileDetail()->sole();
        $this->assertSame($contact, $profile->contact_details);
        $this->assertSame('Ringkasan dari modal', $profile->about);
        $this->actingAs(User::factory()->jobSeeker()->create())->get($dashboard)->assertOk()
            ->assertDontSee('https://example.test/portfolio')->assertDontSee('Alamat uji');
    }

    public function test_optional_pronouns_can_be_set_and_cleared(): void
    {
        $user = User::factory()->jobSeeker()->create(['name' => 'Nama Pencari Kerja']);
        $update = route('jobseeker.profile.update');
        $dashboard = route('dashboard.job_seeker');

        $this->actingAs($user)->patch($update, ['name' => $user->name, 'pronouns' => 'she/her'])
            ->assertRedirect(route('dashboard.job_seeker'));
        $this->get($dashboard)->assertOk()->assertSeeTextInOrder([$user->name, '(she/her)']);
        $this->get(route('dashboard.job_seeker'))->assertOk()
            ->assertSee('<select id="intro-pronouns" name="pronouns"', false)
            ->assertSee('<option value="she/her" selected>she/her</option>', false);
        $this->patch($update, ['name' => 'Nama Baru'])->assertSessionHasNoErrors();
        $this->assertSame('she/her', $user->jobSeekerProfileDetail()->sole()->pronouns);
        $this->patch($update, ['name' => 'Nama Baru', 'pronouns' => str_repeat('a', 41)])
            ->assertSessionHasErrors('pronouns');
        $this->patch($update, ['name' => 'Nama Baru', 'pronouns' => 'custom'])
            ->assertSessionHasErrors('pronouns');
        $user->jobSeekerProfileDetail()->update(['pronouns' => 'she/they']);
        $this->patch($update, ['name' => 'Nama Baru', 'pronouns' => 'she/they'])->assertSessionHasNoErrors();
        $this->get(route('dashboard.job_seeker'))->assertSee('<option value="she/they" selected>she/they</option>', false);
        $this->patch($update, ['name' => 'Nama Baru', 'pronouns' => ''])
            ->assertSessionHasNoErrors();
        $this->assertNull($user->jobSeekerProfileDetail()->sole()->pronouns);
        $this->get($dashboard)->assertOk()->assertDontSee('(she/her)');
    }

    public function test_name_form_remains_available_before_detail_migration(): void
    {
        Schema::drop('job_seeker_profile_details');

        $this->actingAs(User::factory()->jobSeeker()->create())
            ->get(route('dashboard.job_seeker'))->assertOk()
            ->assertSee('Simpan Profil')
            ->assertDontSee('data-section-panel="cv"', false)
            ->assertDontSee('id="cv-file"', false);
    }

    public function test_sections_save_independently_and_display_saved_entries(): void
    {
        $user = User::factory()->jobSeeker()->create();
        $this->actingAs($user);
        $edit = route('dashboard.job_seeker');
        $sections = [
            'education' => ['school' => 'Universitas Uji', 'program' => 'Teknik Informatika'],
            'experience' => ['company' => 'Perusahaan Uji', 'position' => 'Analis'],
            'skills' => ['name' => 'Analisis Data'],
        ];

        foreach ($sections as $section => $entry) {
            $this->patch(route('jobseeker.profile.section', $section), ['items' => [$entry]])
                ->assertRedirect($edit.'#profile-'.$section)->assertSessionHasNoErrors();
        }

        $detail = JobSeekerProfileDetail::where('user_id', $user->id)->sole();
        foreach ($sections as $section => $entry) {
            $this->assertSame([$entry], $detail->{$section});
        }
        $this->get($edit)->assertOk()->assertSee('Universitas Uji')
            ->assertSee('Perusahaan Uji')->assertSee('Analisis Data');

        $otherUser = User::factory()->jobSeeker()->create();
        JobSeekerProfileDetail::create([
            'user_id' => $otherUser->id,
            'skills' => [['name' => 'Keterampilan Akun Lain']],
        ]);

        $this->patch(route('jobseeker.profile.update'), ['name' => 'Nama Terbaru'])->assertRedirect($edit);
        $this->get(route('dashboard.job_seeker'))->assertOk()
            ->assertSee('Nama Terbaru')
            ->assertSee('Universitas Uji')->assertSee('Perusahaan Uji')->assertSee('Analisis Data')
            ->assertSee('id="profile-skills-title"', false)
            ->assertSee('href="'.route('dashboard.job_seeker', ['edit' => 'skills']).'"', false)
            ->assertDontSee('Keterampilan Akun Lain');
        $this->get(route('jobseeker.profile.edit', ['edit' => 'skills']))
            ->assertRedirect(route('dashboard.job_seeker', ['edit' => 'skills']));
        $this->get(route('dashboard.job_seeker', ['edit' => 'skills']))
            ->assertOk()->assertSee('aria-controls="skills-editor"', false)
            ->assertSee('data-open-editor-on-load', false);
        $this->get($edit)->assertOk()->assertSee('Universitas Uji')->assertSee('Perusahaan Uji')
            ->assertSee('Analisis Data')->assertDontSee('Keterampilan Akun Lain');

        $this->from($edit)->patch(route('jobseeker.profile.section', 'education'), [
            'items' => [5 => ['school' => 'Sekolah Baru', 'program' => '']],
        ])->assertSessionHasErrorsIn('education', 'items.0.program');
        $this->get($edit)->assertSee('wajib diisi')->assertSee('Sekolah Baru');
        $this->assertSame([$sections['education']], $detail->fresh()->education);

        $this->patch(route('jobseeker.profile.section', 'skills'), [])->assertRedirect($edit.'#profile-skills');
        $this->assertSame([], $detail->fresh()->skills);
        $this->get(route('dashboard.job_seeker'))->assertOk()
            ->assertDontSee('id="profile-skills-title"', false)
            ->assertSee('id="profile-education-title"', false)
            ->assertSee('id="profile-experience-title"', false);
    }

    public function test_dashboard_section_editor_reopens_on_error_and_replaces_saved_entries(): void
    {
        $user = User::factory()->jobSeeker()->create();
        $detail = JobSeekerProfileDetail::saveFor($user, ['activities' => [[
            'name' => 'Komunitas Awal', 'role' => 'Anggota', 'activity_type' => 'organization',
        ]]]);
        $dashboard = route('dashboard.job_seeker');
        $update = route('jobseeker.profile.section', 'activities');
        $this->actingAs($user)->get($dashboard)->assertOk()
            ->assertSee('aria-controls="activities-editor"', false)
            ->assertSee('<dialog id="activities-editor" data-profile-section', false)
            ->assertSee('value="Komunitas Awal"', false)
            ->assertDontSee('data-open-editor-on-load', false);

        $entry = ['name' => 'Komunitas Baru', 'role' => '', 'activity_type' => 'organization'];
        $this->from($dashboard)->patch($update, ['profile_origin' => 'dashboard', 'items' => [$entry]])
            ->assertRedirect($dashboard)->assertSessionHasErrorsIn('activities', 'items.0.role');
        $this->get($dashboard)->assertOk()->assertSee('data-open-editor-on-load', false)
            ->assertSee('value="Komunitas Baru"', false);
        $this->assertSame('Komunitas Awal', $detail->fresh()->activities[0]['name']);

        $entry['role'] = 'Koordinator';
        $this->patch($update, ['profile_origin' => 'dashboard', 'items' => [$entry]])
            ->assertRedirect($dashboard.'#profile-activities')->assertSessionHasNoErrors();
        $this->assertSame([$entry], $detail->fresh()->activities);
    }

    public function test_only_the_job_seeker_can_upload_and_replace_their_own_photo(): void
    {
        Storage::fake('local');
        $user = User::factory()->jobSeeker()->create();
        $upload = route('jobseeker.profile.photo.store');
        $photo = route('jobseeker.profile.photo.show');
        $dashboard = route('dashboard.job_seeker');
        $png = fn () => UploadedFile::fake()->createWithContent('profile.png', base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+j5CgAAAAASUVORK5CYII='
        ));

        $this->post($upload, ['photo' => $png()])->assertRedirect(route('login'));
        $this->actingAs(User::factory()->employer()->create())->post($upload, ['photo' => $png()])->assertForbidden();
        $this->actingAs($user)->from($dashboard)->post($upload, ['photo' => UploadedFile::fake()->create('invalid.pdf')])
            ->assertSessionHasErrorsIn('photo', 'photo');
        $this->post($upload, ['photo' => $png(), 'from' => 'dashboard'])->assertRedirect($dashboard);
        $original = $user->fresh()->profile_photo_path;
        Storage::disk('local')->assertExists($original);
        $this->actingAs($user->fresh())->get($photo)->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->get($dashboard)->assertSee('src="'.$photo.'"', false);

        $this->actingAs(User::factory()->jobSeeker()->create())->get($photo)->assertNotFound();
        $this->actingAs($user)->post($upload, ['photo' => $png()])->assertRedirect(route('dashboard.job_seeker'));
        Storage::disk('local')->assertMissing($original);
        Storage::disk('local')->assertExists($user->fresh()->profile_photo_path);
    }

    public function test_job_seeker_can_replace_and_reset_their_banner(): void
    {
        Storage::fake('local');
        $user = User::factory()->jobSeeker()->create();
        $dashboard = route('dashboard.job_seeker');
        $upload = route('jobseeker.profile.banner.store');
        $download = route('jobseeker.profile.banner.show');
        $reset = route('jobseeker.profile.banner.delete');
        $image = fn () => UploadedFile::fake()->createWithContent('banner.png', base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+j5CgAAAAASUVORK5CYII='
        ));

        $this->post($upload, ['banner' => $image()])->assertRedirect(route('login'));
        $this->actingAs(User::factory()->employer()->create())->post($upload, ['banner' => $image()])->assertForbidden();
        $this->actingAs($user)->from($dashboard)
            ->post($upload, ['banner' => UploadedFile::fake()->create('banner.pdf')])
            ->assertSessionHasErrorsIn('banner', 'banner');

        $this->post($upload, ['banner' => $image()])->assertRedirect($dashboard);
        $original = $user->fresh()->profile_banner_path;
        Storage::disk('local')->assertExists($original);
        $this->actingAs($user->fresh())->get($download)->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->get($dashboard)->assertSee('Lihat semua lamaran')->assertSee('Ubah Banner');
        $this->actingAs(User::factory()->jobSeeker()->create())->get($download)->assertNotFound();

        $this->actingAs($user)->post($upload, ['banner' => $image()])->assertRedirect($dashboard);
        $replacement = $user->fresh()->profile_banner_path;
        Storage::disk('local')->assertMissing($original);
        Storage::disk('local')->assertExists($replacement);

        $this->delete($reset)->assertRedirect($dashboard);
        Storage::disk('local')->assertMissing($replacement);
        $this->assertNull($user->fresh()->profile_banner_path);
        $this->actingAs($user->fresh())->get($dashboard)->assertSee('Tambah Banner');
    }

    public function test_cv_is_validated_private_replaceable_and_deletable(): void
    {
        Storage::fake('local');
        $owner = User::factory()->jobSeeker()->create();
        $this->actingAs($owner);
        $upload = route('jobseeker.profile.cv.upload');
        $download = route('jobseeker.profile.cv.download');
        $preview = route('jobseeker.profile.cv.preview');
        $edit = route('dashboard.job_seeker');
        $content = "%PDF-1.4\n%%EOF\n";
        $pdf = fn () => UploadedFile::fake()->createWithContent('cv.pdf', $content);

        $this->get($preview)->assertNotFound();
        $this->from($edit)->post($upload, ['cv' => UploadedFile::fake()->create('cv.txt')])
            ->assertSessionHasErrorsIn('cv', 'cv');
        $this->post($upload, ['cv' => $pdf()])->assertRedirect($edit.'#profile-cv')->assertSessionHasNoErrors();
        $detail = JobSeekerProfileDetail::where('user_id', $owner->id)->sole();
        $original = $detail->cv_path;
        Storage::disk('local')->assertExists($original);
        $this->get($download)->assertOk()->assertDownload('CV.pdf');
        $this->get($preview)->assertOk()->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('Content-Disposition', 'inline; filename=CV.pdf')->assertStreamedContent($content);
        $this->get(route('dashboard.job_seeker', ['edit' => 'cv']))->assertOk()
            ->assertSee('data-open-panel="cv"', false)
            ->assertSee('href="'.$preview.'" target="_blank"', false)
            ->assertSee('form="profile-cv-delete"', false);
        $this->actingAs(User::factory()->jobSeeker()->create());
        $this->get($download)->assertNotFound();
        $this->get($preview)->assertNotFound();

        $this->actingAs($owner)->post($upload, ['cv' => $pdf()])->assertRedirect($edit.'#profile-cv');
        $replacement = $detail->fresh()->cv_path;
        Storage::disk('local')->assertExists($replacement);
        Storage::disk('local')->assertMissing($original);

        $this->delete(route('jobseeker.profile.cv.delete'))->assertRedirect($edit.'#profile-cv');
        Storage::disk('local')->assertMissing($replacement);
        $this->get($download)->assertNotFound();
        $this->get($preview)->assertNotFound();
    }

    public function test_save_updates_only_the_logged_in_users_name_and_refreshes_form(): void
    {
        $user = User::factory()->jobSeeker()->create();
        $other = User::factory()->jobSeeker()->create(['name' => 'Pengguna Lain']);

        $this->actingAs($user)
            ->followingRedirects()
            ->patch(route('jobseeker.profile.update'), [
                'name' => 'Nama Terbaru',
                'id' => $other->id,
                'role' => User::ROLE_EMPLOYER,
                'email' => 'other@example.test',
            ])
            ->assertOk()
            ->assertSee('Profil berhasil diperbarui.')
            ->assertSee('value="Nama Terbaru"', false);

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Nama Terbaru',
            'email' => $user->email,
            'role' => User::ROLE_JOB_SEEKER,
        ]);
        $this->assertSame('Pengguna Lain', $other->fresh()->name);
    }

    public function test_validation_displays_error_below_name(): void
    {
        $user = User::factory()->jobSeeker()->create(['name' => 'Nama Awal']);
        $editUrl = route('dashboard.job_seeker');

        $this->actingAs($user)->from($editUrl)
            ->patch(route('jobseeker.profile.update'), ['name' => '   '])
            ->assertRedirect($editUrl)->assertSessionHasErrors('name');

        $this->get($editUrl)->assertOk()
            ->assertSee('aria-describedby="name-error"', false)
            ->assertSee('Nama lengkap wajib diisi.');
        $this->assertSame('Nama Awal', $user->fresh()->name);
    }

    public function test_guest_and_employer_cannot_open_or_save_job_seeker_form(): void
    {
        $editUrl = route('dashboard.job_seeker');
        $updateUrl = route('jobseeker.profile.update');
        $data = ['name' => 'Perubahan ilegal'];

        $this->get($editUrl)->assertRedirect(route('login'));
        $this->patch($updateUrl, $data)->assertRedirect(route('login'));
        $this->post(route('jobseeker.profile.cv.upload'))->assertRedirect(route('login'));
        $this->get(route('jobseeker.profile.cv.preview'))->assertRedirect(route('login'));

        $employer = User::factory()->employer()->create(['name' => 'Perusahaan']);
        $this->actingAs($employer)->get($editUrl)->assertForbidden();
        $this->patch($updateUrl, $data)->assertForbidden();
        $this->patch(route('jobseeker.profile.section', 'education'))->assertForbidden();
        $this->get(route('jobseeker.profile.cv.download'))->assertForbidden();
        $this->get(route('jobseeker.profile.cv.preview'))->assertForbidden();
        $this->assertSame('Perusahaan', $employer->fresh()->name);

        $this->patchJson(route('profile.update'), ['name' => 'Nama Baru Perusahaan'])
            ->assertOk()->assertJsonPath('user.name', 'Nama Baru Perusahaan');
        $this->getJson(route('profile.show'))->assertOk()
            ->assertJsonPath('name', 'Nama Baru Perusahaan');
    }

    public function test_experience_and_skills_can_be_updated_and_read_back(): void
    {
        $user = User::factory()->jobSeeker()->create();
        $this->actingAs($user);

        $edit = route('dashboard.job_seeker');

        $this->patch(route('jobseeker.profile.section', 'experience'), [
            'items' => [
                ['company' => 'Perusahaan Lama', 'position' => 'Staf'],
            ],
        ])->assertSessionHasNoErrors();

        $this->patch(route('jobseeker.profile.section', 'skills'), [
            'items' => [
                ['name' => 'Microsoft Word'],
            ],
        ])->assertSessionHasNoErrors();

        $this->patch(route('jobseeker.profile.section', 'experience'), [
            'items' => [
                ['company' => 'Perusahaan Baru', 'position' => 'Analis Data'],
            ],
        ])->assertSessionHasNoErrors();

        $this->patch(route('jobseeker.profile.section', 'skills'), [
            'items' => [
                ['name' => 'SQL'],
            ],
        ])->assertSessionHasNoErrors();

        $detail = JobSeekerProfileDetail::where('user_id', $user->id)->sole();

        $this->assertSame([
            ['company' => 'Perusahaan Baru', 'position' => 'Analis Data'],
        ], $detail->fresh()->experience);

        $this->assertSame([
            ['name' => 'SQL'],
        ], $detail->fresh()->skills);

        $this->get($edit)
            ->assertOk()
            ->assertSee('Perusahaan Baru')
            ->assertSee('Analis Data')
            ->assertSee('SQL')
            ->assertDontSee('Perusahaan Lama')
            ->assertDontSee('Microsoft Word');
    }
    public function test_patch_can_remove_one_education_or_experience_entry_without_removing_the_others(): void
    {
        $user = User::factory()->jobSeeker()->create();
        $detail = JobSeekerProfileDetail::create([
            'user_id' => $user->id,
            'education' => [
                ['school' => 'Kampus A', 'program' => 'Informatika'],
                ['school' => 'Kampus B', 'program' => 'Manajemen'],
            ],
            'experience' => [
                ['company' => 'Perusahaan A', 'position' => 'Analis'],
                ['company' => 'Perusahaan B', 'position' => 'Koordinator'],
            ],
        ]);

        $this->actingAs($user)->patch(route('jobseeker.profile.section', 'education'), [
            'items' => [1 => ['school' => 'Kampus B', 'program' => 'Manajemen']],
        ])->assertRedirect(route('dashboard.job_seeker').'#profile-education');
        $this->patch(route('jobseeker.profile.section', 'experience'), [
            'items' => [1 => ['company' => 'Perusahaan B', 'position' => 'Koordinator']],
        ])->assertRedirect(route('dashboard.job_seeker').'#profile-experience');

        $this->assertSame([['school' => 'Kampus B', 'program' => 'Manajemen']], $detail->fresh()->education);
        $this->assertSame([['company' => 'Perusahaan B', 'position' => 'Koordinator']], $detail->fresh()->experience);
    }
}
