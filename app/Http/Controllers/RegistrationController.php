<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class RegistrationController extends Controller
{
    /**
     * Handle public registration where registration type / role is specified.
     *
     * Whitelists only 'job_seeker' and 'employer'. Explicitly rejects 'admin'
     * and any non-whitelisted roles, ensuring roles are never trusted raw.
     */
    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $resolvedRole = $this->resolvePublicRole($request);
        $validated = $this->validateRegistrationFields($request);

        $user = User::register([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $validated['password'],
            'role' => $resolvedRole->value,
        ]);

        return $this->registrationSuccessResponse($request, $user, $resolvedRole);
    }

    private function resolvePublicRole(Request $request): UserRole
    {
        $request->validate([
            'role' => ['required', 'string'],
        ], [
            'role.required' => 'Pilihan peran / tipe registrasi wajib diisi.',
        ]);

        $normalizedRole = strtolower(trim((string) $request->input('role')));

        if (in_array($normalizedRole, ['admin', 'administrator', 'superadmin'], true)) {
            throw ValidationException::withMessages([
                'role' => ['Pendaftaran peran Admin tidak diizinkan melalui form publik.'],
            ]);
        }

        $resolvedRole = UserRole::fromRegistrationType($normalizedRole);
        if ($resolvedRole === null) {
            throw ValidationException::withMessages([
                'role' => ['Peran yang dipilih tidak valid. Pilihan hanya pencari kerja atau perusahaan.'],
            ]);
        }

        return $resolvedRole;
    }

    /**
     * @return array{name: string, email: string, password: string}
     */
    private function validateRegistrationFields(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'name.required' => 'Nama lengkap / perusahaan wajib diisi.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Masukkan alamat email yang valid.',
            'email.unique' => 'Alamat email tersebut sudah terdaftar.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.min' => 'Kata sandi minimal terdiri dari :min karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi belum sama.',
        ]);
    }

    private function registrationSuccessResponse(Request $request, User $user, UserRole $role): JsonResponse|RedirectResponse
    {
        if ($request->wantsJson()) {
            return response()->json([
                'message' => 'Akun berhasil dibuat.',
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->role,
                ],
            ], 201);
        }

        $redirectRoute = $role === UserRole::JOB_SEEKER ? 'jobseeker.register' : 'employer.register';

        return redirect()
            ->route($redirectRoute)
            ->with('status', "Akun {$role->label()} berhasil dibuat. Silakan masuk saat fitur autentikasi tersedia.");
    }
}
