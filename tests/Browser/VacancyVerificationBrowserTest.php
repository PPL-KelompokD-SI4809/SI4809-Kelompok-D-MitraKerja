<?php

namespace Tests\Browser;

use App\Models\JobVacancy;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class VacancyVerificationBrowserTest extends DuskTestCase
{
    use DatabaseTruncation;

    public function test_employer_submission_reaches_admin_queue_and_admin_can_approve_or_request_revision(): void
    {
        $employer = User::factory()->employer()->create();
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $makeDraft = function (string $position) use ($employer): JobVacancy {
            $vacancy = new JobVacancy([
                'position' => $position,
                'description' => 'Deskripsi pekerjaan untuk pengujian verifikasi.',
                'location' => 'Bandung',
                'employment_type' => 'Penuh waktu',
                'work_arrangement' => 'On-site',
                'required_skills' => ['Administrasi'],
                'languages' => ['Bahasa Indonesia'],
                'language_levels' => ['Dasar'],
                'experience_requirements' => [['field' => 'Administrasi', 'months' => 0]],
                'education_level' => 'SMA/SMK',
                'education_field' => 'Semua jurusan',
            ]);
            $vacancy->employer_id = $employer->id;
            $vacancy->save();

            return $vacancy;
        };
        $approved = $makeDraft('Lowongan Disetujui Browser');
        $revision = $makeDraft('Lowongan Revisi Browser');

        $this->browse(function (Browser $browser) use ($admin, $employer, $approved, $revision): void {
            $browser->loginAs($employer)->visit(route('kelola-lowongan.show', $approved->id))
                ->assertSee('Ajukan untuk verifikasi')
                ->click("form[action='".route('kelola-lowongan.submit', $approved->id)."'] button[type='submit']")
                ->waitForText('Lowongan berhasil diajukan untuk verifikasi.');
            $browser->visit(route('kelola-lowongan.show', $revision->id))
                ->click("form[action='".route('kelola-lowongan.submit', $revision->id)."'] button[type='submit']")
                ->waitForText('Lowongan berhasil diajukan untuk verifikasi.');

            $browser->loginAs($admin)->visit(route('admin.vacancies.queue'))
                ->assertSee('Lowongan Disetujui Browser')
                ->assertSee('Lowongan Revisi Browser');
            $approve = "form[action='".route('admin.vacancies.approve', $approved->id)."'] button[type='submit']";
            $browser->visit(route('admin.vacancies.show', $approved->id))
                ->click($approve)
                ->waitFor('#action-confirmation[open]')
                ->assertSeeIn('#action-confirmation', 'Lowongan Disetujui Browser')
                ->click('#action-confirmation [value="cancel"]')
                ->waitUntilMissing('#action-confirmation[open]')
                ->assertPathIs(parse_url(route('admin.vacancies.show', $approved->id), PHP_URL_PATH))
                ->assertSee('Menunggu verifikasi')
                ->click($approve)
                ->waitFor('#action-confirmation[open]')
                ->click('#action-confirmation [value="confirm"]')
                ->waitForText('Lowongan berhasil disetujui');
            $browser->loginAs($employer)->visit(route('kelola-lowongan.show', $approved->id))
                ->assertSee('Disetujui')
                ->assertSeeLink('Lihat kandidat');
            $browser->loginAs($admin);
            $browser->visit(route('admin.vacancies.show', $revision->id))
                ->click('[data-decision="'.JobVacancy::STATUS_NEEDS_REVISION.'"]')
                ->waitFor('#verification-note-dialog[open]')
                ->type('#decision_note', 'Mohon lengkapi rincian tanggung jawab posisi.')
                ->click("form[action='".route('admin.vacancies.decide', $revision->id)."'] button[type='submit']")
                ->waitForText('Permintaan perbaikan lowongan');
            $browser->loginAs($employer)->visit(route('kelola-lowongan.show', $revision->id))
                ->assertSee('Perlu perbaikan')
                ->assertSee('Mohon lengkapi rincian tanggung jawab posisi.');
        });

        $this->assertSame(JobVacancy::STATUS_APPROVED, $approved->fresh()->status);
        $this->assertSame(JobVacancy::STATUS_NEEDS_REVISION, $revision->fresh()->status);
        $this->assertSame('Mohon lengkapi rincian tanggung jawab posisi.', $revision->fresh()->decision_note);
    }
}
