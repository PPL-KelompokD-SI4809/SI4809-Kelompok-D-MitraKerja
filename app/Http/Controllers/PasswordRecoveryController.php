<?php

namespace App\Http\Controllers;

use App\Jobs\SendPasswordRecoveryLink;
use App\Services\PasswordRecovery;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Throwable;

class PasswordRecoveryController extends Controller
{
    private const EMAIL_RULES = ['required', 'string', 'email', 'max:255'];

    private const PRIVATE_HEADERS = [
        'Cache-Control' => 'no-store, private',
        'Referrer-Policy' => 'no-referrer',
    ];

    public function send(Request $request): RedirectResponse
    {
        $validated = $request->validate(['email' => self::EMAIL_RULES], [
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Masukkan alamat email yang valid.',
            'email.max' => 'Alamat email maksimal 255 karakter.',
        ]);

        try {
            SendPasswordRecoveryLink::dispatch($validated['email']);
        } catch (Throwable $exception) {
            Log::error('Permintaan pemulihan kata sandi gagal diproses.', [
                'exception_type' => $exception::class,
            ]);
        }

        return redirect()->route('password.request')->with(
            'status',
            'Jika alamat email terdaftar, tautan pemulihan akan dikirim. Periksa kotak masuk dan folder spam.',
        );
    }

    public function edit(Request $request, #[\SensitiveParameter] string $token, PasswordRecovery $recovery): Response|RedirectResponse
    {
        $email = $request->query('email');
        if (! $this->validLinkInput($email, $token) || ! $recovery->hasValidToken($email, $token)) {
            return $this->invalidLink();
        }

        return response()->view('auth.reset-password', compact('email', 'token'), 200, self::PRIVATE_HEADERS);
    }

    public function update(Request $request, #[\SensitiveParameter] string $token, PasswordRecovery $recovery): RedirectResponse
    {
        $email = $request->input('email');
        if (! $this->validLinkInput($email, $token)) {
            return $this->invalidLink();
        }

        $validator = Validator::make($request->only('password', 'password_confirmation'), [
            'password' => [
                'bail', 'required', 'string', 'min:8', 'confirmed',
                static function (string $attribute, string $value, Closure $fail): void {
                    if (strlen($value) > 72 || str_contains($value, "\0")) {
                        $fail('Kata sandi maksimal 72 byte dan tidak boleh memuat karakter null.');
                    }
                },
            ],
        ], [
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.min' => 'Kata sandi baru minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi baru belum sama.',
        ]);

        if ($validator->fails()) {
            return redirect()->route('password.reset', compact('email', 'token'))
                ->withErrors($validator)
                ->withHeaders(self::PRIVATE_HEADERS);
        }

        if (! $recovery->reset($email, $token, $validator->validated()['password'])) {
            return $this->invalidLink();
        }

        $request->session()->regenerate();

        return redirect()->route('login')
            ->with('password_reset_status', 'Kata sandi berhasil diubah. Silakan masuk dengan kata sandi baru.')
            ->withHeaders(self::PRIVATE_HEADERS);
    }

    private function validLinkInput(mixed $email, #[\SensitiveParameter] string $token): bool
    {
        return Validator::make(compact('email', 'token'), [
            'email' => self::EMAIL_RULES,
            'token' => ['required', 'string', 'size:64', 'alpha_num:ascii'],
        ])->passes();
    }

    private function invalidLink(): RedirectResponse
    {
        return redirect()->route('password.request')
            ->withErrors(['link' => 'Tautan pemulihan tidak valid atau sudah kedaluwarsa. Minta tautan baru di bawah ini.'])
            ->withHeaders(self::PRIVATE_HEADERS);
    }
}
