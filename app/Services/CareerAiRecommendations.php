<?php

namespace App\Services;

use App\Models\JobVacancy;
use App\Models\User;
use Generator;
use Illuminate\Database\Eloquent\Builder;

final class CareerAiRecommendations
{
    public function __construct(
        private readonly CareerAiMatcher $matcher,
        private readonly CareerCvText $cv,
    ) {}

    public function eventsFor(User $user): Generator
    {
        $profile = yield from $this->readProfile($user);

        if (! $profile->hasEvidence()) {
            yield [
                'results' => [],
                'message' => 'Isi keterampilan, pengalaman, atau preferensi kerja untuk mulai mencocokkan lowongan.',
                'cv_unreadable' => $profile->cvUnreadable(),
            ];

            return;
        }

        yield from $this->matchAvailableVacancies($user, $profile);
    }

    private function readProfile(User $user): Generator
    {
        yield ['progress' => 15, 'message' => 'Menyiapkan data karier dari profil'];
        $detail = $user->jobSeekerProfileDetail;
        $facts = $this->matcher->profileFacts($detail);
        $cvPath = $detail?->cv_path;
        $hasCv = filled($cvPath);

        if ($hasCv) {
            yield ['progress' => 30, 'message' => 'Memeriksa teks pada CV'];
        }

        $cvText = $this->cv->read($cvPath);
        $cvEvidence = $hasCv && $cvText === '' ? null : $cvText;

        return new CareerMatchProfile($user->id, $facts, $cvEvidence);
    }

    private function matchAvailableVacancies(User $user, CareerMatchProfile $profile): Generator
    {
        yield ['progress' => 45, 'message' => 'Mengumpulkan lowongan aktif'];
        $availableVacancies = $this->availableVacancies($user);
        $availableCount = $availableVacancies->count();

        if ($availableCount === 0) {
            yield [
                'results' => [],
                'message' => JobVacancy::published()->exists()
                    ? 'Anda sudah melamar semua lowongan aktif. Pantau tahapnya di Lamaran Saya.'
                    : 'Belum ada lowongan aktif untuk dicocokkan.',
                'cv_unreadable' => $profile->cvUnreadable(),
            ];

            return;
        }

        yield ['progress' => 65, 'message' => 'Membandingkan profil dengan kebutuhan lowongan'];
        [$recommendations, $reviewed] = yield from $this->rankVacancies($profile, $availableVacancies, $availableCount);

        yield [
            'results' => $recommendations->all(),
            'reviewed' => $reviewed,
            'cv_unreadable' => $profile->cvUnreadable(),
            'message' => $recommendations->isEmpty() ? 'Belum ditemukan rekomendasi yang sesuai dengan data karier Anda.' : null,
        ];
    }

    private function availableVacancies(User $user): Builder
    {
        return JobVacancy::published()
            ->whereDoesntHave('applications', fn ($query) => $query->forJobSeeker($user))
            ->with('employer.companyProfile');
    }

    private function rankVacancies(
        CareerMatchProfile $profile,
        Builder $availableVacancies,
        int $availableCount,
    ): Generator {
        $recommendations = collect();
        $reviewed = 0;
        $batchSize = CareerAiMatcher::BATCH_SIZE;
        $batches = $availableVacancies->lazyByIdDesc($batchSize)->chunk($batchSize);

        foreach ($batches as $batch) {
            $vacancies = $batch->collect();
            $matches = $this->matcher->rank($profile, $vacancies);
            $recommendations = $recommendations->concat($matches)
                ->sortByDesc('score')->take(CareerAiMatcher::RESULT_LIMIT)->values();
            $reviewed += $vacancies->count();

            if ($reviewed < $availableCount) {
                yield [
                    'progress' => 65 + (int) (30 * $reviewed / $availableCount),
                    'message' => "Memeriksa lowongan yang tersedia ($reviewed/$availableCount)",
                ];
            }
        }

        return [$recommendations, $reviewed];
    }
}
