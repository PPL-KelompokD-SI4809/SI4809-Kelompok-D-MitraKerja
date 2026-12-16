<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Http\Controllers\Concerns\HandlesRoleRegistration;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class JobSeekerRegistrationController extends Controller
{
    use HandlesRoleRegistration;

    /**
     * Display the public registration form for job seekers.
     */
    public function create(): View
    {
        return view('auth.register-jobseeker');
    }

    /**
     * Create a job-seeker account with the job_seeker role.
     *
     * The role is strictly enforced by the server and never trusted from raw user input.
     * Any attempt to register as Admin or other unwhitelisted roles is explicitly rejected.
     */
    public function store(Request $request): RedirectResponse
    {
        return $this->handleRoleRegistration(
            $request,
            ['job_seeker', 'jobseeker', 'pencari_kerja', 'pencari-kerja'],
            [
                'role' => UserRole::JOB_SEEKER,
                'redirectRoute' => 'jobseeker.register',
                'nameRequiredMessage' => 'Nama lengkap wajib diisi.',
                'invalidRoleMessage' => 'Peran yang dipilih tidak valid untuk pendaftaran pencari kerja.',
                'successMessage' => 'Akun pencari kerja berhasil dibuat. Silakan masuk dengan akun Anda.',
                'unavailableMessage' => 'Pendaftaran belum dapat diproses karena penyimpanan akun dan peran pencari kerja belum tersedia. Silakan hubungi pengelola aplikasi.',
                'requireMissingRole' => true,
            ]
        );
    }
}
