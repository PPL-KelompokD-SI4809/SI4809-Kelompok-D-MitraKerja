<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

trait AuthenticatesSession
{
    /**
     * Validate login email/password with optional extra rules (e.g. role).
     *
     * @param  array<string, mixed>  $extraRules
     * @return array<string, mixed>
     */
    protected function validateLoginCredentials(Request $request, array $extraRules = []): array
    {
        return $request->validate($extraRules + [
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:4096'],
        ], [
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Masukkan alamat email yang valid.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);
    }

    /**
     * Attempt authentication and regenerate the session on success.
     *
     * @param  array<string, mixed>  $credentials
     */
    protected function attemptSessionLogin(Request $request, array $credentials): void
    {
        try {
            $authenticated = Auth::attempt($credentials);
        } catch (QueryException) {
            throw ValidationException::withMessages([
                'email' => 'Layanan masuk sedang tidak tersedia. Silakan coba kembali nanti.',
            ]);
        }

        if (! $authenticated) {
            throw ValidationException::withMessages([
                'email' => 'Email atau kata sandi tidak sesuai.',
            ]);
        }

        $request->session()->regenerate();
    }
}
