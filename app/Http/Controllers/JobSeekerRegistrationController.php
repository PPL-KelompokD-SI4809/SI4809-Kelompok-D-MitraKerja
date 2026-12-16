<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;

class JobSeekerRegistrationController extends PublicRoleRegistrationController
{
    protected function registrationView(): string
    {
        return 'auth.register-jobseeker';
    }

    protected function allowedRoleAliases(): array
    {
        return ['job_seeker', 'jobseeker', 'pencari_kerja', 'pencari-kerja'];
    }

    protected function registrationConfig(): array
    {
        return [
            'role' => UserRole::JOB_SEEKER,
            'redirectRoute' => 'jobseeker.register',
            'nameRequiredMessage' => 'Nama lengkap wajib diisi.',
            'invalidRoleMessage' => 'Peran yang dipilih tidak valid untuk pendaftaran pencari kerja.',
            'successMessage' => 'Akun pencari kerja berhasil dibuat. Silakan masuk dengan akun Anda.',
            'unavailableMessage' => 'Pendaftaran belum dapat diproses karena penyimpanan akun dan peran pencari kerja belum tersedia. Silakan hubungi pengelola aplikasi.',
            'requireMissingRole' => true,
        ];
    }
}
