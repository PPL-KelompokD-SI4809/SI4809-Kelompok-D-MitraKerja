<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Support\PublicRegistrationConfig;

class EmployerRegistrationController extends PublicRoleRegistrationController
{
    protected function registrationConfig(): PublicRegistrationConfig
    {
        return new PublicRegistrationConfig(
            view: 'auth.register-employer',
            allowedRoleAliases: ['employer', 'perusahaan', 'pemberi_kerja', 'pemberi-kerja'],
            role: UserRole::EMPLOYER,
            redirectRoute: 'employer.register',
            nameRequiredMessage: 'Nama perusahaan / penanggung jawab wajib diisi.',
            invalidRoleMessage: 'Peran yang dipilih tidak valid untuk pendaftaran perusahaan.',
            successMessage: 'Akun perusahaan berhasil dibuat. Silakan masuk saat fitur autentikasi tersedia.',
            unavailableMessage: 'Pendaftaran belum dapat diproses karena penyimpanan akun dan peran perusahaan belum tersedia. Silakan hubungi pengelola aplikasi.',
        );
    }
}
