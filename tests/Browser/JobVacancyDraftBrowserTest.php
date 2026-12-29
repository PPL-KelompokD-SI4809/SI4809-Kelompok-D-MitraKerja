<?php

namespace Tests\Browser;

use App\Models\JobVacancy;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class JobVacancyDraftBrowserTest extends DuskTestCase
{
    use DatabaseTruncation;

    public function test_employer_can_create_reopen_edit_and_delete_a_draft_and_cancel_delete(): void
    {
        $employer = User::factory()->employer()->create();

        $this->browse(function (Browser $browser) use ($employer): void {
            $browser->loginAs($employer)->visit(route('employer.drafts.create'))
                ->assertSee('Buat draft lowongan')
                ->type('#position', 'Staf Administrasi Browser')
                ->type('#location', 'Bandung')
                ->click("button[aria-controls='employment_type-listbox']")->click('#employment_type-option-1')
                ->click("button[aria-controls='work_arrangement-listbox']")->click('#work_arrangement-option-1')
                ->type('#description', 'Mengelola administrasi harian perusahaan.')
                ->type('#required_skills-entry', 'Administrasi')->keys('#required_skills-entry', ['{ENTER}'])
                ->type('#languages-entry', 'Bahasa Indonesia')->keys('#languages-entry', ['{ENTER}'])
                ->click("button[aria-controls='language-level-0-listbox']")->click('#language-level-0-option-1')
                ->type('#experience-field-0', 'Administrasi')
                ->type('#experience-months-0', '0')
                ->click("button[aria-controls='education_level-listbox']")->click('#education_level-option-1')
                ->type('#education_field', 'Semua jurusan')
                ->click("#vacancy-draft-form button[type='submit']")
                ->waitForText('Draft lowongan berhasil disimpan.')
                ->assertInputValue('#position', 'Staf Administrasi Browser');

            $browser->visit(route('employer.drafts.index'))->clickLink('Edit draft')
                ->assertInputValue('#position', 'Staf Administrasi Browser')
                ->clear('#position')->type('#position', 'Admin Operasional Browser')
                ->click("#vacancy-draft-form button[type='submit']")
                ->waitForText('Perubahan draft berhasil disimpan.')
                ->refresh()->assertInputValue('#position', 'Admin Operasional Browser');

            $browser->visit(route('employer.drafts.index'))
                ->click('article button[type="submit"]')->waitFor('#action-confirmation[open]')
                ->click('#action-confirmation [value="cancel"]')->waitUntilMissing('#action-confirmation[open]')
                ->assertSee('Admin Operasional Browser');
            $browser->click('article button[type="submit"]')
                ->waitFor('#action-confirmation[open]')->click('#action-confirmation [value="confirm"]')
                ->waitForText('Draft lowongan berhasil dihapus.')
                ->waitUntilMissingText('Admin Operasional Browser')
                ->assertSee('Belum ada draft.');
        });

        $this->assertDatabaseCount('job_vacancies', 0);
    }

    public function test_empty_position_is_rejected_by_server_side_validation(): void
    {
        $employer = User::factory()->employer()->create();
        $draft = new JobVacancy([
            'position' => 'Staf untuk validasi',
            'location' => 'Bandung',
            'description' => 'Deskripsi lowongan untuk pemeriksaan validasi posisi.',
            'employment_type' => 'Penuh waktu',
            'work_arrangement' => 'On-site',
            'required_skills' => ['Administrasi'],
            'languages' => ['Bahasa Indonesia'],
            'language_levels' => ['Dasar'],
            'experience_requirements' => [['field' => 'Administrasi', 'months' => 0]],
            'education_level' => 'SMA/SMK',
            'education_field' => 'Semua jurusan',
        ]);
        $draft->employer_id = $employer->id;
        $draft->status = JobVacancy::STATUS_DRAFT;
        $draft->save();

        $this->browse(function (Browser $browser) use ($employer, $draft): void {
            $browser->loginAs($employer)->visit(route('kelola-lowongan.show', $draft->id));
            $browser->visit(route('employer.drafts.edit', $draft->id))
                ->script("document.querySelector('#position').value = ''; document.querySelector('#vacancy-draft-form').submit();");
            $browser->waitForText('The position field is required.')
                ->assertInputValue('#position', '');
        });
    }
}
