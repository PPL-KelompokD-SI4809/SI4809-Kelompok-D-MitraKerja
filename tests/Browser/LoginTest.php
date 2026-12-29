<?php

namespace Tests\Browser;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class LoginTest extends DuskTestCase
{
    use DatabaseTruncation;

    public function test_job_seeker_employer_and_admin_can_log_in_and_log_out(): void
    {
        $jobSeeker = User::factory()->jobSeeker()->create(['password' => 'Rahasia123!']);
        $employer = User::factory()->employer()->create(['password' => 'Rahasia123!']);
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'password' => 'Rahasia123!']);

        $this->browse(function (Browser $browser) use ($jobSeeker, $employer, $admin): void {
            foreach ([
                [$jobSeeker, 'job_seeker', route('dashboard.job_seeker')],
                [$employer, 'employer', route('dashboard.employer')],
            ] as [$user, $role, $dashboard]) {
                $browser->visit(route('login', ['role' => $role]))
                    ->type('#email', $user->email)->type('#password', 'Rahasia123!')
                    ->click("form[action='".route('login.store')."'] button[type='submit']")
                    ->waitForLocation($dashboard)->assertPathIs(parse_url($dashboard, PHP_URL_PATH));
                $browser->script("Array.from(document.querySelectorAll('button[type=\"submit\"]')).find(button => button.textContent.trim() === 'Keluar' && button.getClientRects().length)?.click();");
                $browser->waitFor('#action-confirmation[open]')
                    ->click('#action-confirmation [value="confirm"]')->waitForLocation(route('login'));
                $browser->visit(route('login', ['role' => $role]))
                    ->type('#email', $user->email)->type('#password', 'salah')
                    ->click("form[action='".route('login.store')."'] button[type='submit']")
                    ->waitForText('Email atau kata sandi tidak sesuai.');
            }

            $browser->visit(route('admin.login'))->type('#email', $admin->email)
                ->type('#password', 'Rahasia123!')->click("form[action='".route('admin.login.store')."'] button[type='submit']")
                ->waitForLocation(route('admin.dashboard'))->assertPathIs(parse_url(route('admin.dashboard'), PHP_URL_PATH));
            $browser->visit(route('admin.vacancies.queue'))->assertSee('Antrean pengajuan lowongan');
            $browser->script("Array.from(document.querySelectorAll('#main-header button[type=\"submit\"]')).find(button => button.textContent.trim() === 'Keluar' && button.getClientRects().length)?.click();");
            $browser->waitFor('#action-confirmation[open]')->click('#action-confirmation [value="cancel"]')
                ->waitUntilMissing('#action-confirmation[open]')->assertSee('Antrean pengajuan lowongan');
        });

        $this->browse(function (Browser $browser) use ($jobSeeker, $employer, $admin): void {
            foreach ([
                [$jobSeeker, [route('dashboard.employer'), route('admin.dashboard')]],
                [$employer, [route('dashboard.job_seeker'), route('admin.dashboard')]],
                [$admin, [route('dashboard.job_seeker'), route('dashboard.employer')]],
            ] as [$user, $restrictedUrls]) {
                $browser->loginAs($user);
                foreach ($restrictedUrls as $restrictedUrl) {
                    $browser->visit($restrictedUrl)->assertSee('403');
                }
            }
        });
    }
}
