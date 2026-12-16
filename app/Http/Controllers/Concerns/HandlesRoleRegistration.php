<?php

namespace App\Http\Controllers\Concerns;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

trait HandlesRoleRegistration
{
    /**
     * Validate public registration input, enforce the server-assigned role,
     * and persist the new user account safely.
     *
     * @param  list<string>  $allowedRoleAliases
     * @param  array{
     *     role: UserRole,
     *     redirectRoute: string,
     *     nameRequiredMessage: string,
     *     invalidRoleMessage: string,
     *     successMessage: string,
     *     unavailableMessage: string,
     *     requireMissingRole?: bool,
     * }  $config
     */
    protected function handleRoleRegistration(Request $request, array $allowedRoleAliases, array $config): RedirectResponse
    {
        if ($request->has('role')) {
            $normalizedRole = strtolower(trim((string) $request->input('role')));

            if (in_array($normalizedRole, ['admin', 'administrator', 'superadmin'], true)) {
                return back()
                    ->withInput($request->except('password', 'password_confirmation'))
                    ->withErrors(['role' => 'Pendaftaran peran Admin tidak diizinkan melalui form publik.']);
            }

            if (! in_array($normalizedRole, $allowedRoleAliases, true)) {
                return back()
                    ->withInput($request->except('password', 'password_confirmation'))
                    ->withErrors(['role' => $config['invalidRoleMessage']]);
            }
        }

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ];

        if ($config['requireMissingRole'] ?? false) {
            $rules['role'] = ['missing'];
        }

        $validated = $request->validate($rules, [
            'name.required' => $config['nameRequiredMessage'],
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Masukkan alamat email yang valid.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.min' => 'Kata sandi minimal terdiri dari :min karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi belum sama.',
        ]);

        try {
            if (! Schema::hasTable('users') || ! Schema::hasColumn('users', 'role')) {
                return $this->registrationDependencyUnavailable($request, $config['unavailableMessage']);
            }

            if (! in_array('role', (new User)->getFillable(), true)) {
                return $this->registrationDependencyUnavailable($request, $config['unavailableMessage']);
            }

            validator(
                ['email' => $validated['email']],
                ['email' => [Rule::unique('users', 'email')]],
                ['email.unique' => 'Alamat email tersebut sudah terdaftar.']
            )->validate();

            User::query()->create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => $validated['password'],
                'role' => $config['role']->value,
            ]);
        } catch (QueryException) {
            return $this->registrationDependencyUnavailable($request, $config['unavailableMessage']);
        }

        return redirect()
            ->route($config['redirectRoute'])
            ->with('status', $config['successMessage']);
    }

    protected function registrationDependencyUnavailable(Request $request, string $message): RedirectResponse
    {
        return back()
            ->withInput($request->only(['name', 'email']))
            ->withErrors(['registration' => $message]);
    }
}
