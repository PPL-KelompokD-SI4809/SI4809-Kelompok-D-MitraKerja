<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Support\PublicRegistrationConfig;

class JobSeekerRegistrationController extends PublicRoleRegistrationController
{
    protected function registrationConfig(): PublicRegistrationConfig
    {
        return new PublicRegistrationConfig(
            view: 'auth.register-jobseeker',
            allowedRoleAliases: ['job_seeker', 'jobseeker', 'pencari_kerja', 'pencari-kerja'],
            role: UserRole::JOB_SEEKER,
            redirectRoute: 'jobseeker.register',
            nameRequiredMessage: 'Nama lengkap wajib diisi.',
            invalidRoleMessage: 'Peran yang dipilih tidak valid untuk pendaftaran pencari kerja.',
            successMessage: 'Akun pencari kerja berhasil dibuat. Silakan masuk dengan akun Anda.',
            unavailableMessage: 'Pendaftaran belum dapat diproses karena penyimpanan akun dan peran pencari kerja belum tersedia. Silakan hubungi pengelola aplikasi.',
            requireMissingRole: true,
        );
    }
}
