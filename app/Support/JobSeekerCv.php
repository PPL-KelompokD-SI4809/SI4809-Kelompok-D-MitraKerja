<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class JobSeekerCv
{
    public static function exists(?string $path): bool
    {
        return filled($path) && Storage::disk('local')->exists($path);
    }

    public static function response(?string $path, string $disposition = 'inline'): StreamedResponse
    {
        abort_unless(self::exists($path), 404);

        return Storage::disk('local')->response($path, 'CV.pdf', [
            'Content-Type' => 'application/pdf',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ], $disposition);
    }
}
