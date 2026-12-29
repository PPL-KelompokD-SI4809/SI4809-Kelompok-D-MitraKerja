<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\PublicRegistrationConfig;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

abstract class PublicRoleRegistrationController extends Controller
{
    /**
     * Return role-specific registration configuration.
     */
    abstract protected function registrationConfig(): PublicRegistrationConfig;

    /**
     * Display the public registration form.
     */
    public function create(): View
    {
        return view($this->registrationConfig()->view);
    }

    /**
     * Validate public registration input, enforce the server-assigned role,
     * and persist the new user account safely.
     */
    public function store(Request $request): RedirectResponse
    {
        $config = $this->registrationConfig();

        if ($rejection = $this->rejectInvalidRoleInput($request, $config)) {
            return $rejection;
        }

        $validated = $this->validateRegistrationInput($request, $config);

        if ($failure = $this->persistAccount($request, $validated, $config)) {
            return $failure;
        }

        return redirect()
            ->route($config->redirectRoute)
            ->with('status', $config->successMessage);
    }

    private function rejectInvalidRoleInput(Request $request, PublicRegistrationConfig $config): ?RedirectResponse
    {
        if (! $request->has('role')) {
            return null;
        }

        $normalizedRole = strtolower(trim((string) $request->input('role')));

        if (in_array($normalizedRole, ['admin', 'administrator', 'superadmin'], true)) {
            return back()
                ->withInput($request->except('password', 'password_confirmation'))
                ->withErrors(['role' => 'Pendaftaran peran Admin tidak diizinkan melalui form publik.']);
        }

        if (! in_array($normalizedRole, $config->allowedRoleAliases, true)) {
            return back()
                ->withInput($request->except('password', 'password_confirmation'))
                ->withErrors(['role' => $config->invalidRoleMessage]);
        }

        return null;
    }

    /**
     * @return array{name: string, email: string, password: string}
     */
    private function validateRegistrationInput(Request $request, PublicRegistrationConfig $config): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ];

        if ($config->requireMissingRole) {
            $rules['role'] = ['missing'];
        }

        return $request->validate($rules, [
            'name.required' => $config->nameRequiredMessage,
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Masukkan alamat email yang valid.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.min' => 'Kata sandi minimal terdiri dari :min karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi belum sama.',
        ]);
    }

    /**
     * @param  array{name: string, email: string, password: string}  $validated
     */
    private function persistAccount(Request $request, array $validated, PublicRegistrationConfig $config): ?RedirectResponse
    {
        try {
            if (! $this->registrationStorageReady()) {
                return $this->registrationDependencyUnavailable($request, $config->unavailableMessage);
            }

            validator(
                ['email' => $validated['email']],
                ['email' => [Rule::unique('users', 'email')]],
                ['email.unique' => 'Alamat email tersebut sudah terdaftar.']
            )->validate();

            User::register([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => $validated['password'],
                'role' => $config->role->value,
            ]);
        } catch (QueryException) {
            return $this->registrationDependencyUnavailable($request, $config->unavailableMessage);
        }

        return null;
    }

    private function registrationStorageReady(): bool
    {
        return Schema::hasTable('users')
            && Schema::hasColumn('users', 'role')
            && in_array('role', (new User)->getFillable(), true);
    }

    protected function registrationDependencyUnavailable(Request $request, string $message): RedirectResponse
    {
        return back()
            ->withInput($request->only(['name', 'email']))
            ->withErrors(['registration' => $message]);
    }
}
