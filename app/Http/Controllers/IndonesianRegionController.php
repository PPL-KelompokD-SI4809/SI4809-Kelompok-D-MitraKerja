<?php

namespace App\Http\Controllers;

use Illuminate\Http\Client\HttpClientException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use UnexpectedValueException;

class IndonesianRegionController extends Controller
{
    public function __invoke(?string $parent = null): JsonResponse
    {
        $path = match (true) {
            $parent === null => 'provinces.json',
            str_contains($parent, '.') => "districts/{$parent}.json",
            default => "regencies/{$parent}.json",
        };

        try {
            $regions = Cache::remember("profile-regions:{$path}", now()->addDays(7), function () use ($path, $parent) {
                $data = Http::acceptJson()->connectTimeout(2)->timeout(5)
                    ->get("https://wilayah.id/api/{$path}")->throw()->json('data');

                if (! is_array($data) || $data === []) {
                    throw new UnexpectedValueException('Missing region data.');
                }

                $prefix = $parent === null ? '' : preg_quote($parent.'.', '/');

                return array_values(array_map(function ($region) use ($prefix) {
                    $code = $region['code'] ?? null;
                    $name = $region['name'] ?? null;

                    if (! is_string($code) || ! preg_match('/\A'.$prefix.'[0-9]{2}\z/', $code)
                        || ! is_string($name) || trim($name) === '') {
                        throw new UnexpectedValueException('Invalid region data.');
                    }

                    return ['code' => $code, 'name' => trim($name)];
                }, $data));
            });
        } catch (HttpClientException|UnexpectedValueException) {
            return response()->json(['message' => 'Saran wilayah belum tersedia.'], 503);
        }

        return response()->json(['data' => $regions]);
    }
}
