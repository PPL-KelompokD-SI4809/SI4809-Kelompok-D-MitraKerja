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
            $browser->loginAs($user)->visit(route('jobseeker.profile.edit'))
                ->assertSee('Lengkapi Profil');

            foreach ([
                'education' => ['school' => 'Universitas Browser', 'program' => 'Informatika'],
                'experience' => ['company' => 'PT Browser', 'position' => 'Analis'],
                'skills' => ['name' => 'Analisis Data'],
            ] as $section => $fields) {
                $browser->click("#{$section} [data-add-entry]");
                foreach ($fields as $field => $value) {
                    $browser->type("#{$section} [data-entry-field='{$field}']", $value);
                }
                $browser->click("#{$section} button[type='submit']")
                    ->waitForText('berhasil disimpan.');
            }

            $browser->refresh()
                ->assertInputValue("#education [data-entry-field='school']", 'Universitas Browser')
                ->assertInputValue("#experience [data-entry-field='company']", 'PT Browser')
                ->assertInputValue("#skills [data-entry-field='name']", 'Analisis Data');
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
                foreach ($values['edited'] as $field => $value) {
                    $selector = "#{$section} [data-entries] fieldset:first-child [data-entry-field='{$field}']";
                    $browser->clear($selector)->type($selector, $value);
                }
                $browser->click("#{$section} button[type='submit']")
                    ->waitForText('berhasil disimpan.')
                    ->refresh();
                foreach ($values['edited'] as $field => $value) {
                    $browser->assertInputValue("#{$section} [data-entries] fieldset:first-child [data-entry-field='{$field}']", $value);
                }

                $browser->click("#{$section} [data-add-entry]");
                foreach ($values['added'] as $field => $value) {
                    $browser->type("#{$section} [data-entries] fieldset:nth-child(2) [data-entry-field='{$field}']", $value);
                }
                $browser->click("#{$section} button[type='submit']")
                    ->waitForText('berhasil disimpan.')
                    ->refresh();
                foreach ($values['added'] as $field => $value) {
                    $browser->assertInputValue("#{$section} [data-entries] fieldset:nth-child(2) [data-entry-field='{$field}']", $value);
                }

                $browser->click("#{$section} [data-entries] fieldset:first-child [data-remove-entry]")
                    ->click("#{$section} button[type='submit']")
                    ->waitForText('berhasil disimpan.')
                    ->refresh();
                foreach ($values['added'] as $field => $value) {
                    $browser->assertInputValue("#{$section} [data-entries] fieldset:first-child [data-entry-field='{$field}']", $value);
                }
            }

            $browser->attach('#cv-file', $cvPath)
                ->click("#cv button[type='submit']")
                ->waitForText('CV berhasil disimpan.')
                ->refresh()->assertSee('Unduh CV tersimpan')
                ->click('#cv form button[type="submit"]')
                ->waitForText('CV berhasil dihapus.')
                ->refresh()->assertSee('Belum ada CV yang diunggah.');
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
