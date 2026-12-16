<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Http\Controllers\Concerns\HandlesRoleRegistration;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EmployerRegistrationController extends Controller
{
    use HandlesRoleRegistration;

    /**
     * Display the public registration form for employers / companies.
     */
    public function create(): View
    {
        return view('auth.register-employer');
    }

    /**
     * Create an employer account with the employer role.
     *
     * The role is strictly enforced by the server and never trusted from raw user input.
     * Any attempt to register as Admin or other unwhitelisted roles is explicitly rejected.
     */
    public function store(Request $request): RedirectResponse
    {
        return $this->handleRoleRegistration(
            $request,
            ['employer', 'perusahaan', 'pemberi_kerja', 'pemberi-kerja'],
            [
                'role' => UserRole::EMPLOYER,
                'redirectRoute' => 'employer.register',
                'nameRequiredMessage' => 'Nama perusahaan / penanggung jawab wajib diisi.',
                'invalidRoleMessage' => 'Peran yang dipilih tidak valid untuk pendaftaran perusahaan.',
                'successMessage' => 'Akun perusahaan berhasil dibuat. Silakan masuk saat fitur autentikasi tersedia.',
                'unavailableMessage' => 'Pendaftaran belum dapat diproses karena penyimpanan akun dan peran perusahaan belum tersedia. Silakan hubungi pengelola aplikasi.',
            ]
        );
    }
}
