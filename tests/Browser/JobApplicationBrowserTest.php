<?php

namespace Tests\Browser;

use App\Models\JobApplication;
use App\Models\JobVacancy;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class JobApplicationBrowserTest extends DuskTestCase
{
    use DatabaseTruncation;

    public function test_job_seeker_can_apply_view_details_and_cannot_create_a_duplicate(): void
    {
        $employer = User::factory()->employer()->create();
        $jobSeeker = User::factory()->jobSeeker()->create();
        $vacancy = new JobVacancy([
            'position' => 'Analis Data Browser',
            'description' => 'Menganalisis dan menyajikan data.',
            'location' => 'Jakarta',
        ]);
        $vacancy->employer_id = $employer->id;
        $vacancy->forceFill([
            'status' => JobVacancy::STATUS_APPROVED,
            'verification_decision' => JobVacancy::DECISION_APPROVED,
            'verified_at' => now(),
            'published_at' => now(),
        ]);
        $vacancy->save();

        $this->browse(function (Browser $browser) use ($jobSeeker, $vacancy): void {
            $browser->loginAs($jobSeeker)->visit(route('vacancies.show', $vacancy->id))
                ->type('#cover_letter', 'Saya tertarik melamar posisi ini.')
                ->click("form[action='".route('jobseeker.vacancies.apply', $vacancy->id)."'] button[type='submit']")
                ->waitForText('Lamaran berhasil dikirim.')
                ->visit(route('jobseeker.applications.status.index'))
                ->assertSee('Status Lamaran Saya')->assertSee('Analis Data Browser')->assertSee('Dikirim')
                ->clickLink('Lihat Detail')
                ->assertPathBeginsWith('/dashboard/pencari-kerja/lamaran/')
                ->assertSee('Detail Status Lamaran')->assertSee('Analis Data Browser')->assertSee('Dikirim');
            $browser->visit(route('vacancies.show', $vacancy->id))
                ->assertSee('Anda sudah mengirimkan lamaran untuk lowongan ini.');
        });

        $this->assertDatabaseCount('job_applications', 1);
        $this->assertDatabaseHas('job_applications', [
            'job_vacancy_id' => $vacancy->id,
            'job_seeker_id' => $jobSeeker->id,
            'status' => JobApplication::STATUS_SUBMITTED,
        ]);
    }
}
