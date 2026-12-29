<?php

namespace App\Http\Controllers;

use App\Models\JobVacancy;
use App\Services\CareerAiMatcher;
use App\Services\CareerCvText;
use Generator;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class CareerAiMatchController extends Controller
{
    public function __invoke(Request $request, CareerAiMatcher $matcher, CareerCvText $cv): StreamedResponse|JsonResponse
    {
        if (blank(config('services.career_matching.key'))) {
            return response()->json(['message' => 'Pencocokan AI belum tersedia.'], 503);
        }

        $user = $request->user();

        return response()->stream(function () use ($user, $matcher, $cv): Generator {
            $event = static fn (array $payload): string => json_encode($payload, JSON_THROW_ON_ERROR)."\n";

            try {
                yield $event(['progress' => 15, 'message' => 'Menyiapkan data karier dari profil']);
                $profile = $user->jobSeekerProfileDetail;
                $facts = $matcher->profileFacts($profile);
                $cvPath = $profile?->cv_path;
                if (filled($cvPath)) {
                    yield $event(['progress' => 30, 'message' => 'Memeriksa teks pada CV']);
                }
                $cvText = $cv->read($cvPath);
                $cvUnreadable = filled($cvPath) && $cvText === '';
                if ($facts === [] && $cvText === '') {
                    yield $event([
                        'results' => [],
                        'message' => 'Isi keterampilan, pengalaman, atau preferensi kerja untuk mulai mencocokkan lowongan.',
                        'cv_unreadable' => $cvUnreadable,
                    ]);

                    return;
                }

                yield $event(['progress' => 45, 'message' => 'Mengumpulkan lowongan aktif']);
                $availableVacancies = JobVacancy::published()
                    ->whereDoesntHave('applications', fn ($query) => $query->forJobSeeker($user))
                    ->with('employer.companyProfile');
                $availableCount = $availableVacancies->count();
                if ($availableCount === 0) {
                    yield $event([
                        'results' => [],
                        'message' => JobVacancy::published()->exists()
                            ? 'Anda sudah melamar semua lowongan aktif. Pantau tahapnya di Lamaran Saya.'
                            : 'Belum ada lowongan aktif untuk dicocokkan.',
                        'cv_unreadable' => $cvUnreadable,
                    ]);

                    return;
                }

                yield $event(['progress' => 65, 'message' => 'Membandingkan profil dengan kebutuhan lowongan']);
                $recommendations = collect();
                $reviewed = 0;
                foreach ($availableVacancies->lazyByIdDesc(CareerAiMatcher::BATCH_SIZE)->chunk(CareerAiMatcher::BATCH_SIZE) as $batch) {
                    $vacancies = $batch->collect();
                    $recommendations = $recommendations
                        ->concat($matcher->rank($user->id, $facts, $vacancies, $cvText))
                        ->sortByDesc('score')->take(CareerAiMatcher::RESULT_LIMIT)->values();
                    $reviewed += $vacancies->count();

                    if ($reviewed < $availableCount) {
                        yield $event([
                            'progress' => 65 + (int) (30 * $reviewed / $availableCount),
                            'message' => "Memeriksa lowongan yang tersedia ($reviewed/$availableCount)",
                        ]);
                    }
                }

                yield $event([
                    'results' => $recommendations->all(),
                    'reviewed' => $reviewed,
                    'cv_unreadable' => $cvUnreadable,
                    'message' => $recommendations->isEmpty() ? 'Belum ditemukan rekomendasi yang sesuai dengan data karier Anda.' : null,
                ]);
            } catch (ConnectionException $error) {
                Log::warning('Server MitraKerja tidak dapat terhubung ke AISUBS.', ['exception' => $error::class]);
                yield $event(['error' => 'Server MitraKerja belum bisa terhubung ke layanan AI. Silakan coba lagi.']);
            } catch (RequestException $error) {
                $status = $error->response->status();
                Log::warning('AISUBS menolak permintaan pencocokan.', ['status' => $status]);
                yield $event(['error' => match ($status) {
                    401, 403 => 'Akses ke layanan AI tidak dapat diverifikasi.',
                    402, 429 => 'Layanan AI sedang membatasi permintaan. Silakan coba lagi nanti.',
                    default => 'Layanan AI belum dapat memproses pencocokan. Silakan coba lagi.',
                }]);
            } catch (Throwable $error) {
                Log::warning('Pencocokan karier tidak berhasil.', ['exception' => $error::class, 'code' => $error->getCode()]);
                yield $event(['error' => 'Pencocokan belum berhasil. Silakan coba lagi.']);
            }
        }, headers: ['Content-Type' => 'application/x-ndjson', 'Cache-Control' => 'private, no-store']);
    }
}
