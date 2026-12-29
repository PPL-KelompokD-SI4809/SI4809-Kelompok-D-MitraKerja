<?php

namespace Database\Seeders;

use App\Models\JobSeekerProfileDetail;
use App\Models\JobVacancy;
use App\Models\User;
use App\Notifications\RecruitmentNotification;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class MitraKerjaDemoSeeder extends Seeder
{
    public function run(): void
    {
        $password = getenv('MITRAKERJA_DEMO_PASSWORD');
        if (! is_string($password) || strlen($password) < 12 || strlen($password) > 72) {
            throw new RuntimeException('Set MITRAKERJA_DEMO_PASSWORD to a password of 12 to 72 bytes before seeding demo accounts.');
        }

        $data = json_decode(file_get_contents(__DIR__.'/fixtures/mitrakerja-demo.json'), true, flags: JSON_THROW_ON_ERROR);

        DB::transaction(function () use ($data, $password): void {
            foreach ($data['employers'] as $entry) {
                $employer = $this->demoAccount($entry, User::ROLE_EMPLOYER, $password);
                if (! $employer->companyProfile()->exists()) {
                    $employer->companyProfile()->forceCreate($entry['profile']);
                }

                foreach ($entry['vacancies'] as $vacancy) {
                    $this->createVacancy($employer, $vacancy);
                }
            }

            foreach ($data['job_seekers'] as $entry) {
                $jobSeeker = $this->demoAccount($entry, User::ROLE_JOB_SEEKER, $password);
                if (! $jobSeeker->jobSeekerProfileDetail()->exists()) {
                    JobSeekerProfileDetail::saveFor($jobSeeker, $entry['profile']);
                }
            }
        }, 3);
    }

    private function demoAccount(array $entry, string $role, string $password): User
    {
        $user = User::query()->firstOrCreate(['email' => $entry['email']], [
            'name' => $entry['name'],
            'password' => $password,
            'role' => $role,
        ]);

        if ($user->role !== $role) {
            throw new RuntimeException('Conflicting role for demo account '.$entry['email']);
        }

        if ($user->wasRecentlyCreated) {
            $user->forceFill(['email_verified_at' => now()])->save();
        }

        return $user;
    }

    private function createVacancy(User $employer, array $entry): void
    {
        $attributes = $entry['attributes'];
        $vacancy = JobVacancy::query()->firstOrNew([
            'employer_id' => $employer->id,
            'position' => $attributes['position'],
        ]);

        if ($vacancy->exists) {
            return;
        }

        $decision = $entry['decision'];
        $decidedAt = now();
        $published = $decision === JobVacancy::STATUS_APPROVED;

        $vacancy->employer()->associate($employer);
        $vacancy->fill($attributes)->forceFill([
            'status' => $decision,
            'verification_decision' => $published ? JobVacancy::DECISION_APPROVED : null,
            'verified_at' => $published ? $decidedAt : null,
            'published_at' => $published ? $decidedAt : null,
            'reviewed_at' => $published ? null : $decidedAt,
            'decision_note' => $published ? null : $entry['note'],
        ])->save();

        $employer->notifyNow(RecruitmentNotification::vacancySubmitted($vacancy));
        $vacancy->verificationDecisions()->create([
            'decision' => $decision,
            'note' => $entry['note'],
            'decided_at' => $decidedAt,
        ]);
    }
}
