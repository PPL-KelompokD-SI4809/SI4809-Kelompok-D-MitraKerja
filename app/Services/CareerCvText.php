<?php

namespace App\Services;

use App\Support\JobSeekerCv;
use Illuminate\Process\Exceptions\ProcessTimedOutException;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\Process\Exception\ExceptionInterface;

final class CareerCvText
{
    public function read(?string $path): string
    {
        if (! JobSeekerCv::exists($path)) {
            return '';
        }

        try {
            $result = Process::timeout(6)->run([
                config('services.career_matching.pdftotext') ?: 'pdftotext',
                '-enc', 'UTF-8', '-f', '1', '-l', '10', Storage::disk('local')->path($path), '-',
            ]);

            return $result->successful() ? Str::lower(Str::squish($result->output())) : '';
        } catch (ProcessTimedOutException|ExceptionInterface) {
            return '';
        }
    }

    /** @return list<string> Public vacancy terms confirmed to appear in the local PDF text. */
    public function matchingTerms(string $text, array $terms): array
    {
        if ($text === '') {
            return [];
        }

        return collect($terms)->filter(fn ($term) => is_string($term) && filled($term))
            ->map(fn (string $term) => Str::squish($term))->unique()
            ->filter(fn (string $term) => preg_match(
                '~(?<![\pL\pN])'.preg_quote(Str::lower($term), '~').'(?![\pL\pN])~u', $text,
            ) === 1)
            ->take(20)->values()->all();
    }
}
