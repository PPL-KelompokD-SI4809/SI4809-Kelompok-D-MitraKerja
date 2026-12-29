<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\CareerAiRecommendations;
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
    public function __invoke(Request $request, CareerAiRecommendations $recommendations): StreamedResponse|JsonResponse
    {
        if (blank(config('services.career_matching.key'))) {
            return response()->json(['message' => 'Pencocokan AI belum tersedia.'], 503);
        }

        $user = $request->user();

        return response()->stream(
            function () use ($user, $recommendations): Generator {
                yield from $this->streamEvents($user, $recommendations);
            },
            headers: ['Content-Type' => 'application/x-ndjson', 'Cache-Control' => 'private, no-store'],
        );
    }

    private function streamEvents(User $user, CareerAiRecommendations $recommendations): Generator
    {
        try {
            foreach ($recommendations->eventsFor($user) as $event) {
                yield self::encode($event);
            }
        } catch (ConnectionException $error) {
            Log::warning('Server MitraKerja tidak dapat terhubung ke AISUBS.', ['exception' => $error::class]);
            yield self::encode(['error' => 'Server MitraKerja belum bisa terhubung ke layanan AI. Silakan coba lagi.']);
        } catch (RequestException $error) {
            $status = $error->response->status();
            Log::warning('AISUBS menolak permintaan pencocokan.', ['status' => $status]);
            yield self::encode(['error' => match ($status) {
                401, 403 => 'Akses ke layanan AI tidak dapat diverifikasi.',
                402, 429 => 'Layanan AI sedang membatasi permintaan. Silakan coba lagi nanti.',
                default => 'Layanan AI belum dapat memproses pencocokan. Silakan coba lagi.',
            }]);
        } catch (Throwable $error) {
            Log::warning('Pencocokan karier tidak berhasil.', ['exception' => $error::class, 'code' => $error->getCode()]);
            yield self::encode(['error' => 'Pencocokan belum berhasil. Silakan coba lagi.']);
        }
    }

    private static function encode(array $payload): string
    {
        return json_encode($payload, JSON_THROW_ON_ERROR)."\n";
    }
}
