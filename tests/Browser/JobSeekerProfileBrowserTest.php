<?php

namespace Tests\Browser;

use App\Models\JobSeekerProfileDetail;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\Storage;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class JobSeekerProfileBrowserTest extends DuskTestCase
{
    use DatabaseTruncation;

    public function test_job_seeker_can_manage_profile_sections_and_cv_in_the_browser(): void
    {
        $user = User::factory()->jobSeeker()->create();
        $cvPath = storage_path('framework/testing/dusk-cv.pdf');
        if (! is_dir(dirname($cvPath))) {
            mkdir(dirname($cvPath), 0777, true);
        }
        file_put_contents($cvPath, "%PDF-1.4\n%%EOF\n");

        $this->browse(function (Browser $browser) use ($user, $cvPath): void {
            $browser->loginAs($user)->visit(route('dashboard.job_seeker'))
                ->assertSee('Lengkapi Profil');

            foreach ([
                'education' => ['school' => 'Universitas Browser', 'program' => 'Informatika'],
                'experience' => ['company' => 'PT Browser', 'position' => 'Analis'],
                'skills' => ['name' => 'Analisis Data'],
            ] as $section => $fields) {
                $panel = "form[data-section-panel='{$section}']";
                $browser->click('[data-section-open="choose"]')
                    ->click("[data-section-panel='choose'] [data-section-open='{$section}']")
                    ->waitFor($panel);
                foreach ($fields as $field => $value) {
                    $browser->type("{$panel} [data-entry-field='{$field}']", $value);
                }
                $browser->click("{$panel} button[type='submit']")
                    ->waitForText('berhasil disimpan.');
            }

            $browser->refresh()
                ->assertSeeIn('#profile-education', 'Universitas Browser')
                ->assertSeeIn('#profile-experience', 'PT Browser')
                ->assertSeeIn('#profile-skills', 'Analisis Data');
            foreach ([
                'education' => [
                    'edited' => ['school' => 'Universitas Diperbarui', 'program' => 'Sistem Informasi'],
                    'added' => ['school' => 'Universitas Baru', 'program' => 'Manajemen'],
                ],
                'experience' => [
                    'edited' => ['company' => 'PT Diperbarui', 'position' => 'Spesialis Data'],
                    'added' => ['company' => 'PT Baru', 'position' => 'Koordinator'],
                ],
                'skills' => [
                    'edited' => ['name' => 'Analisis Bisnis'],
                    'added' => ['name' => 'Komunikasi'],
                ],
            ] as $section => $values) {
                $modal = "#{$section}-editor";
                $opener = "#profile-{$section} [data-open-editor]";
                $browser->click($opener)->waitFor("{$modal}[open]");
                foreach ($values['edited'] as $field => $value) {
                    $selector = "{$modal} [data-entries] fieldset:first-child [data-entry-field='{$field}']";
                    $browser->clear($selector)->type($selector, $value);
                }
                $browser->click("{$modal} button[type='submit']")
                    ->waitForText('berhasil disimpan.')
                    ->click($opener)->waitFor("{$modal}[open]");
                foreach ($values['edited'] as $field => $value) {
                    $browser->assertInputValue("{$modal} [data-entries] fieldset:first-child [data-entry-field='{$field}']", $value);
                }

                $browser->click("{$modal} [data-add-entry]");
                foreach ($values['added'] as $field => $value) {
                    $browser->type("{$modal} [data-entries] fieldset:nth-child(2) [data-entry-field='{$field}']", $value);
                }
                $browser->click("{$modal} button[type='submit']")
                    ->waitForText('berhasil disimpan.')
                    ->click($opener)->waitFor("{$modal}[open]");
                foreach ($values['added'] as $field => $value) {
                    $browser->assertInputValue("{$modal} [data-entries] fieldset:nth-child(2) [data-entry-field='{$field}']", $value);
                }

                $browser->click("{$modal} [data-entries] fieldset:first-child [data-remove-entry]")
                    ->click("{$modal} button[type='submit']")
                    ->waitForText('berhasil disimpan.')
                    ->click($opener)->waitFor("{$modal}[open]");
                foreach ($values['added'] as $field => $value) {
                    $browser->assertInputValue("{$modal} [data-entries] fieldset:first-child [data-entry-field='{$field}']", $value);
                }
                $browser->click("{$modal} [data-cancel-editor]");
            }

            $browser->click('[data-section-open="choose"]')
                ->click('[data-section-panel="choose"] [data-section-open="cv"]')
                ->waitFor('#cv-file')->attach('#cv-file', $cvPath)
                ->click('form[data-section-panel="cv"] button[type="submit"]:not([form])')
                ->waitForText('CV berhasil disimpan.')
                ->assertSeeIn('#profile-cv', 'Lihat CV')
                ->click('#profile-cv [data-section-open="cv"]')
                ->click('[form="profile-cv-delete"]')
                ->waitFor('#action-confirmation[open]')
                ->click('#action-confirmation [value="confirm"]')
                ->waitForText('CV berhasil dihapus.')
                ->assertMissing('#profile-cv');
        });

        $this->assertDatabaseHas('job_seeker_profile_details', ['user_id' => $user->id]);
        $detail = JobSeekerProfileDetail::where('user_id', $user->id)->sole();
        $this->assertSame('Universitas Baru', $detail->education[0]['school']);
        $this->assertSame('PT Baru', $detail->experience[0]['company']);
        $this->assertSame('Komunikasi', $detail->skills[0]['name']);
        $this->assertNull($detail->cv_path);
        Storage::disk('local')->assertDirectoryEmpty('job-seeker-cvs/'.$user->id);
        @unlink($cvPath);
    }
}
