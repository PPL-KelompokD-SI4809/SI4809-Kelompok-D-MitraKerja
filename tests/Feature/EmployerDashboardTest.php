<?php

namespace Tests\Feature;

use App\Models\JobApplication;
use App\Models\JobVacancy;
use App\Models\User;
use App\Models\VerificationDecision;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class EmployerDashboardTest extends TestCase
{
    use RefreshDatabase;

    private function vacancy(User $owner, string $title, string $status): JobVacancy
    {
        return JobVacancy::forceCreate([
            'employer_id' => $owner->id,
            'position' => $title,
            'location' => 'Bandung',
            'work_arrangement' => 'Hybrid',
            'status' => $status,
        ]);
    }

    public function test_notifications_list_only_the_employers_verification_decisions(): void
    {
        $owner = User::factory()->employer()->create();
        $other = User::factory()->employer()->create();
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $url = route('employer.notifications');
        $this->get($url)->assertRedirect(route('login'));
        $this->actingAs($admin)->get($url)->assertForbidden();
        $this->actingAs($owner)->get($url)->assertOk()->assertSeeText('Belum ada notifikasi');

        foreach ([[$owner, 'Analis Data'], [$other, 'Posisi perusahaan lain']] as [$employer, $position]) {
            $vacancy = $this->vacancy($employer, $position, JobVacancy::STATUS_NEEDS_REVISION);
            VerificationDecision::create([
                'job_vacancy_id' => $vacancy->id,
                'admin_id' => $admin->id,
                'decision' => VerificationDecision::DECISION_NEEDS_REVISION,
                'note' => 'Mohon lengkapi deskripsi pekerjaan.',
                'decided_at' => now(),
            ]);
        }

        $this->get(route('dashboard.employer'))->assertOk()->assertSee('href="'.$url.'"', false);
        $this->get($url)->assertOk()
            ->assertSeeText('Analis Data')->assertSeeText('Perlu perbaikan')
            ->assertSeeText('Mohon lengkapi deskripsi pekerjaan.')->assertDontSeeText('Posisi perusahaan lain');
    }

    public function test_dashboard_scopes_each_section_and_counts_only_applications_for_published_jobs(): void
    {
        $owner = User::factory()->employer()->create();
        $other = User::factory()->employer()->create();
        $draft = $this->vacancy($owner, 'Data Analyst', JobVacancy::STATUS_DRAFT);
        $this->vacancy($owner, 'Belum terbit', JobVacancy::STATUS_APPROVED);
        $pending = $this->vacancy($owner, 'Marketing', JobVacancy::STATUS_PENDING_VERIFICATION);
        $job = $this->vacancy($owner, 'Designer', JobVacancy::STATUS_APPROVED);
        $publication = ['verification_decision' => JobVacancy::DECISION_APPROVED, 'verified_at' => now(), 'published_at' => now()];
        $job->forceFill($publication)->save();
        $this->vacancy($other, 'Posisi lain', JobVacancy::STATUS_APPROVED)->forceFill($publication)->save();
        $this->vacancy($other, 'Draft lain', JobVacancy::STATUS_DRAFT);
        JobApplication::submitFor(User::factory()->jobSeeker()->create(), [
            'job_vacancy_id' => $job->id,
            'cover_letter' => 'Saya tertarik dengan posisi ini.',
        ]);

        $response = $this->actingAs($owner)->get(route('dashboard.employer', ['employer_id' => $other->id]))
            ->assertOk()->assertDontSee('Posisi lain')->assertDontSee('Draft lain');

        $this->assertSame([$job->id], $response->viewData('active')->modelKeys());
        $this->assertSame(1, $response->viewData('active')->first()->applications_count);
        $this->assertSame([$draft->id], $response->viewData('drafts')->modelKeys());
        $this->assertSame([$pending->id], $response->viewData('submissions')->modelKeys());
        $response->assertSee('1 pelamar')
            ->assertSee(route('employer.vacancies.applications', $job->id), false)
            ->assertSee(route('employer.drafts.edit', $draft->id), false)
            ->assertSee('Diperbarui')
            ->assertSee(route('kelola-lowongan.show', $pending->id), false)
            ->assertSee('Menunggu verifikasi');
    }

    public function test_empty_dashboard_preserves_profile_and_draft_entry_points(): void
    {
        $owner = User::factory()->employer()->create(['name' => 'Farhan Chanafi']);
        $this->actingAs($owner)->get(route('dashboard.employer'))->assertOk()
            ->assertSee('Farhan Chanafi')->assertSee('FC')
            ->assertSee('Belum ada lowongan yang terbit.')
            ->assertSee('Belum ada draft yang tersimpan.')
            ->assertDontSee('aria-label="Informasi perusahaan"', false)
            ->assertSee('Ubah foto profil')->assertSee('Tambah Banner')
            ->assertSee(route('employer.profile.edit'), false)
            ->assertSee(route('employer.drafts.create'), false)
            ->assertSee(route('employer.drafts.index'), false)
            ->assertSee(route('kelola-lowongan.index'), false);

        $this->get(route('employer.drafts.create'))->assertOk()->assertSee('Simpan draft');
        $this->assertDatabaseCount('job_vacancies', 0);
    }

    public function test_employer_can_upload_and_replace_their_dashboard_photo(): void
    {
        Storage::fake('local');
        $owner = User::factory()->employer()->create();
        $dashboard = route('dashboard.employer');
        $upload = route('employer.profile.photo.store');
        $image = route('employer.profile.photo.show');

        $this->post($upload, ['photo' => $this->profileImage()])->assertRedirect(route('login'));
        $this->actingAs(User::factory()->jobSeeker()->create())
            ->post($upload, ['photo' => $this->profileImage()])->assertForbidden();
        $this->actingAs($owner)->from($dashboard)
            ->post($upload, ['photo' => UploadedFile::fake()->create('invalid.pdf')])
            ->assertRedirect($dashboard)->assertSessionHasErrorsIn('photo', 'photo');

        $this->post($upload, ['photo' => $this->profileImage()])->assertRedirect($dashboard);
        $original = $owner->fresh()->profile_photo_path;
        Storage::disk('local')->assertExists($original);
        $this->actingAs($owner->fresh())->get($image)->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->get($dashboard)->assertSee('src="'.$image.'"', false);

        $this->actingAs(User::factory()->employer()->create())->get($image)->assertNotFound();
        $this->actingAs($owner)->post($upload, ['photo' => $this->profileImage()])->assertRedirect($dashboard);
        Storage::disk('local')->assertMissing($original);
        Storage::disk('local')->assertExists($owner->fresh()->profile_photo_path);
    }

    public function test_employer_can_replace_and_reset_their_dashboard_banner(): void
    {
        Storage::fake('local');
        $owner = User::factory()->employer()->create();
        $dashboard = route('dashboard.employer');
        $upload = route('employer.profile.banner.store');
        $image = route('employer.profile.banner.show');
        $reset = route('employer.profile.banner.delete');

        $this->post($upload, ['banner' => $this->profileImage()])->assertRedirect(route('login'));
        $this->actingAs(User::factory()->jobSeeker()->create())->delete($reset)->assertForbidden();
        $this->actingAs($owner)->from($dashboard)
            ->post($upload, ['banner' => UploadedFile::fake()->create('invalid.pdf')])
            ->assertRedirect($dashboard)->assertSessionHasErrorsIn('banner', 'banner');

        $this->post($upload, ['banner' => $this->profileImage()])->assertRedirect($dashboard);
        $original = $owner->fresh()->profile_banner_path;
        Storage::disk('local')->assertExists($original);
        $this->actingAs($owner->fresh())->get($image)->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->get($dashboard)->assertSee('Ubah Banner')->assertSee('src="'.$image.'"', false);

        $this->actingAs(User::factory()->employer()->create())->get($image)->assertNotFound();
        $this->actingAs($owner)->post($upload, ['banner' => $this->profileImage()])->assertRedirect($dashboard);
        $replacement = $owner->fresh()->profile_banner_path;
        Storage::disk('local')->assertMissing($original);
        Storage::disk('local')->assertExists($replacement);

        $this->delete($reset)->assertRedirect($dashboard);
        Storage::disk('local')->assertMissing($replacement);
        $this->assertNull($owner->fresh()->profile_banner_path);
        $this->actingAs($owner->fresh())->get($dashboard)->assertSee('Tambah Banner');
    }

    private function profileImage(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('profile.png', base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+j5CgAAAAASUVORK5CYII='
        ));
    }

    public function test_dashboard_shows_feedback_and_limits_recent_drafts(): void
    {
        $owner = User::factory()->employer()->create();
        $this->vacancy($owner, 'Draft lama', JobVacancy::STATUS_DRAFT);
        $this->vacancy($owner, '', JobVacancy::STATUS_DRAFT);
        $this->vacancy($owner, 'Draft terbaru', JobVacancy::STATUS_DRAFT);
        $revision = $this->vacancy($owner, 'Perbaikan', JobVacancy::STATUS_NEEDS_REVISION);
        $rejected = $this->vacancy($owner, 'Ditolak', JobVacancy::STATUS_REJECTED);

        $this->actingAs($owner)->get(route('dashboard.employer'))->assertOk()
            ->assertSeeInOrder(['Draft terbaru', 'Lowongan tanpa judul'])->assertDontSee('Draft lama')
            ->assertSeeInOrder(['Perbaikan', 'Ditolak'])
            ->assertSee(route('kelola-lowongan.show', $revision->id).'#catatan-pengajuan', false)
            ->assertSee(route('kelola-lowongan.show', $rejected->id), false);
    }

    public function test_company_profile_modal_validates_and_returns_to_dashboard(): void
    {
        $owner = User::factory()->employer()->create();
        $dashboard = route('dashboard.employer');
        $update = route('employer.profile.update');

        $this->actingAs($owner)->patch($update, ['profile_editor' => 'dashboard-employer'])
            ->assertRedirect($dashboard)->assertSessionHasErrors(['company_name', 'industry', 'address']);
        $this->get($dashboard)->assertOk()->assertSee('data-employer-dialog-open', false);

        $this->patch($update, [
            'profile_editor' => 'dashboard-employer',
            'company_name' => 'PT Mitra Uji',
            'industry' => 'Teknologi',
            'address' => 'Bandung',
            'description' => 'Mengembangkan sistem informasi.',
        ])->assertRedirect($dashboard)->assertSessionHasNoErrors();
        $this->actingAs($owner->fresh())->get($dashboard)->assertOk()->assertSee('PT Mitra Uji')
            ->assertSeeTextInOrder(['PT Mitra Uji', 'Bidang usaha', 'Teknologi', 'Alamat perusahaan', 'Bandung', 'Tentang perusahaan', 'Mengembangkan sistem informasi.'])
            ->assertSee('Profil perusahaan berhasil disimpan.');
    }

    public function test_company_contact_modal_saves_contacts_independently_of_profile_details(): void
    {
        $owner = User::factory()->employer()->create();
        $dashboard = route('dashboard.employer');
        $contact = route('employer.profile.contact');
        $contactDetails = ['contact_email' => 'hr@example.test', 'phone' => '081234567890'];
        $this->actingAs($owner)->patch($contact, $contactDetails)
            ->assertRedirect($dashboard)->assertSessionHasErrorsIn('companyContact', 'profile');

        $this->patch(route('employer.profile.update'), [
            'company_name' => 'PT Mitra Uji',
            'industry' => 'Teknologi',
            'address' => 'Bandung',
        ])->assertSessionHasNoErrors();
        $this->patch($contact, [])->assertRedirect($dashboard)
            ->assertSessionHasErrorsIn('companyContact', ['contact_email', 'phone']);
        $this->patch($contact, $contactDetails + ['website' => 'bukan-url'])
            ->assertRedirect($dashboard)->assertSessionHasErrorsIn('companyContact', 'website');
        $this->get($dashboard)->assertOk()->assertSee('data-employer-dialog-open', false)
            ->assertSee('Masukkan URL situs web yang dimulai dengan https:// atau http://.');

        $this->patch($contact, $contactDetails + [
            'website' => 'https://example.test',
            'address' => 'Alamat lain',
        ])->assertRedirect($dashboard)->assertSessionHasNoErrors();

        $profile = $owner->companyProfile()->firstOrFail();
        $this->assertSame('Bandung', $profile->address);
        $this->assertSame('hr@example.test', $profile->contact_email);
        $this->assertSame('https://example.test', $profile->website);
        $this->assertSame('081234567890', $profile->phone);
        $this->actingAs($owner->fresh())->get($dashboard)->assertOk()->assertSee('Info kontak perusahaan berhasil disimpan.')
            ->assertSee('href="https://example.test"', false);
    }
}
