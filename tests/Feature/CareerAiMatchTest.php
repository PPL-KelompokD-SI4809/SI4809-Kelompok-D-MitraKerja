<?php

namespace Tests\Feature;

use App\Models\JobApplication;
use App\Models\JobSeekerProfileDetail;
use App\Models\JobVacancy;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CareerAiMatchTest extends TestCase
{
    use RefreshDatabase;

    public function test_matches_published_vacancies_with_profile_and_evidence_extracted_locally_from_cv(): void
    {
        config(['services.career_matching.key' => 'test-key']);
        Storage::fake('local');
        $candidate = User::factory()->jobSeeker()->create(['name' => 'Nama Privat']);
        $employer = User::factory()->employer()->create();
        $path = "job-seeker-cvs/{$candidate->id}/resume.pdf";
        Storage::disk('local')->put($path, '%PDF-fixture');
        JobSeekerProfileDetail::saveFor($candidate, [
            'skills' => [['name' => 'SQL', 'level' => 'Mahir']],
            'job_preferences' => ['position' => 'Analis Data'],
            'about' => 'Ringkasan Privat',
            'contact_details' => ['contact_phone' => '081234567890'],
            'cv_path' => $path,
        ]);
        Process::fake(['*pdftotext*' => 'Nama Privat | privat@example.test | Python, JavaScript']);
        $job = JobVacancy::forceCreate([
            'employer_id' => $employer->id, 'position' => 'Analis Data Junior', 'location' => 'Bandung',
            'requirements' => 'Pengalaman analisis data dasar.',
            'required_skills' => ['Python', 'Java'], 'status' => JobVacancy::STATUS_APPROVED,
            'verification_decision' => JobVacancy::DECISION_APPROVED, 'verified_at' => now(), 'published_at' => now(),
        ]);
        $relatedJob = JobVacancy::forceCreate([
            'employer_id' => $employer->id, 'position' => 'Staf Pelaporan', 'location' => 'Bandung',
            'required_skills' => ['SQL'], 'status' => JobVacancy::STATUS_APPROVED,
            'verification_decision' => JobVacancy::DECISION_APPROVED, 'verified_at' => now(), 'published_at' => now(),
        ]);
        $draft = JobVacancy::forceCreate([
            'employer_id' => $employer->id, 'position' => 'Lowongan Draft', 'status' => JobVacancy::STATUS_DRAFT,
        ]);
        Http::preventStrayRequests();
        Http::fake(['https://api.aisubs.id/v1/chat/completions' => Http::response([
            'choices' => [['message' => ['content' => json_encode(['recommendations' => [
                ['id' => $draft->id, 'score' => 99, 'reason' => 'Tidak boleh muncul.'],
                ['id' => $job->id, 'score' => 101, 'reason' => 'Skor di luar batas.'],
                ['id' => $job->id, 'score' => 60, 'reason' => 'Python tercatat pada CV.', 'gap' => 'Java belum tercantum.'],
                ['id' => $job->id, 'score' => 50, 'reason' => 'Duplikat.'],
                ['id' => $relatedJob->id, 'score' => 85, 'reason' => 'SQL relevan untuk pelaporan.', 'gap' => null],
            ]])]]],
        ])]);

        $response = $this->actingAs($candidate)->post(route('jobseeker.career-match'))->assertOk();
        $events = array_map(fn ($line) => json_decode($line, true, flags: JSON_THROW_ON_ERROR),
            explode("\n", trim($response->streamedContent())));
        $this->assertSame([15, 30, 45, 65], array_column($events, 'progress'));
        $data = end($events);
        $this->assertSame(2, $data['reviewed']);
        $this->assertSame([
            route('vacancies.show', $relatedJob, absolute: false),
            route('vacancies.show', $job, absolute: false),
        ], array_column($data['results'], 'url'));
        $this->assertSame([85, 60], array_column($data['results'], 'score'));
        $this->assertSame([null, 'Java belum tercantum.'], array_column($data['results'], 'gap'));
        $this->assertFalse($data['cv_unreadable']);

        Http::assertSent(function (Request $request) use ($job, $relatedJob): bool {
            $prompt = json_decode($request['messages'][1]['content'], true, flags: JSON_THROW_ON_ERROR);
            $vacancies = array_column($prompt['vacancies'], null, 'id');
            $this->assertEqualsCanonicalizing([$job->id, $relatedJob->id], array_keys($vacancies));
            $this->assertSame(['Python'], $vacancies[$job->id]['cv_matches']);
            $this->assertSame('Pengalaman analisis data dasar.', $vacancies[$job->id]['requirements']);
            $this->assertSame('SQL', $prompt['profile']['skills'][0]['name']);
            foreach (['Nama Privat', 'privat@example.test', '081234567890', 'Ringkasan Privat', 'resume.pdf'] as $private) {
                $this->assertStringNotContainsString($private, $request->body());
            }

            return $request->hasHeader('Authorization', 'Bearer test-key');
        });

        $secondResponse = $this->post(route('jobseeker.career-match'))->assertOk()->streamedContent();
        $this->assertSame($response->streamedContent(), $secondResponse);
        Http::assertSentCount(1);

        $job->update(['required_skills' => ['Python', 'Java', 'Git']]);
        $this->post(route('jobseeker.career-match'))->assertOk()->streamedContent();
        Http::assertSentCount(2);
    }

    public function test_empty_profile_and_unavailable_service_provide_feedback_without_calling_provider(): void
    {
        Http::fake();
        $url = route('jobseeker.career-match');
        $this->actingAs(User::factory()->employer()->create())->postJson($url)->assertForbidden();
        $this->actingAs(User::factory()->jobSeeker()->create());
        config(['services.career_matching.key' => null]);
        $this->postJson($url)->assertServiceUnavailable();
        config(['services.career_matching.key' => 'test-key']);
        $response = $this->post($url)->assertOk()->streamedContent();
        $this->assertStringContainsString('Isi keterampilan', $response);
        Http::assertNothingSent();
    }

    public function test_returns_the_three_highest_scores_across_available_vacancy_batches(): void
    {
        config(['services.career_matching.key' => 'test-key']);
        $candidate = User::factory()->jobSeeker()->create();
        $employer = User::factory()->employer()->create();
        JobSeekerProfileDetail::saveFor($candidate, ['skills' => [['name' => 'SQL']]]);
        $published = [
            'employer_id' => $employer->id, 'location' => 'Bandung',
            'status' => JobVacancy::STATUS_APPROVED, 'verification_decision' => JobVacancy::DECISION_APPROVED,
            'verified_at' => now(), 'published_at' => now(),
        ];

        $scores = [];
        for ($i = 1; $i <= 32; $i++) {
            $vacancy = JobVacancy::forceCreate($published + ['position' => "Lowongan $i"]);
            $scores[$vacancy->id] = match ($i) {
                1 => 98,
                2 => 75,
                3 => 88,
                32 => 81,
                default => 24,
            };
        }
        $applied = JobVacancy::forceCreate($published + ['position' => 'Sudah Dilamar']);
        JobApplication::submitFor($candidate, ['job_vacancy_id' => $applied->id]);
        $draft = JobVacancy::forceCreate([
            'employer_id' => $employer->id, 'position' => 'Draft', 'status' => JobVacancy::STATUS_DRAFT,
        ]);

        $evaluatedIds = [];
        Http::preventStrayRequests();
        Http::fake(['https://api.aisubs.id/v1/chat/completions' => function (Request $request) use ($scores, &$evaluatedIds) {
            $prompt = json_decode($request['messages'][1]['content'], true, flags: JSON_THROW_ON_ERROR);
            $batchIds = array_column($prompt['vacancies'], 'id');
            $evaluatedIds = [...$evaluatedIds, ...$batchIds];
            $recommendations = array_map(fn ($id) => [
                'id' => $id, 'score' => $scores[$id] ?? 100, 'reason' => 'SQL relevan.',
            ], $batchIds);

            return Http::response(['choices' => [['message' => [
                'content' => json_encode(['recommendations' => $recommendations], JSON_THROW_ON_ERROR),
            ]]]]);
        }]);

        $response = $this->actingAs($candidate)->post(route('jobseeker.career-match'))->assertOk();
        $events = explode("\n", trim($response->streamedContent()));
        $data = json_decode(end($events), true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame(32, $data['reviewed']);
        $this->assertSame([98, 88, 81], array_column($data['results'], 'score'));
        $this->assertEqualsCanonicalizing(array_keys($scores), $evaluatedIds);
        $this->assertNotContains($applied->id, $evaluatedIds);
        $this->assertNotContains($draft->id, $evaluatedIds);
        Http::assertSentCount(2);
    }

    public function test_connection_failure_returns_actionable_feedback_without_provider_details(): void
    {
        config(['services.career_matching.key' => 'test-key']);
        $candidate = User::factory()->jobSeeker()->create();
        $employer = User::factory()->employer()->create();
        JobSeekerProfileDetail::saveFor($candidate, ['skills' => [['name' => 'SQL']]]);
        $vacancy = JobVacancy::forceCreate([
            'employer_id' => $employer->id, 'position' => 'Analis Data', 'location' => 'Bandung',
            'status' => JobVacancy::STATUS_APPROVED, 'verification_decision' => JobVacancy::DECISION_APPROVED,
            'verified_at' => now(), 'published_at' => now(),
        ]);
        Http::fake(['https://api.aisubs.id/v1/chat/completions' => Http::failedConnection('Detail koneksi internal')]);

        $response = $this->actingAs($candidate)->post(route('jobseeker.career-match'))->assertOk()->streamedContent();
        $this->assertStringContainsString('Server MitraKerja belum bisa terhubung ke layanan AI.', $response);
        $this->assertStringNotContainsString('Detail koneksi internal', $response);

        JobApplication::submitFor($candidate, ['job_vacancy_id' => $vacancy->id]);
        $response = $this->post(route('jobseeker.career-match'))->assertOk()->streamedContent();
        $this->assertStringContainsString('Anda sudah melamar semua lowongan aktif.', $response);
        Http::assertSentCount(1);
    }
}
