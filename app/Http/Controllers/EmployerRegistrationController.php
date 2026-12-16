<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;

class EmployerRegistrationController extends PublicRoleRegistrationController
{
    protected function registrationView(): string
    {
        return 'auth.register-employer';
    }

    protected function allowedRoleAliases(): array
    {
        return ['employer', 'perusahaan', 'pemberi_kerja', 'pemberi-kerja'];
    }

    protected function registrationConfig(): array
    {
        return [
            'role' => UserRole::EMPLOYER,
            'redirectRoute' => 'employer.register',
            'nameRequiredMessage' => 'Nama perusahaan / penanggung jawab wajib diisi.',
            'invalidRoleMessage' => 'Peran yang dipilih tidak valid untuk pendaftaran perusahaan.',
            'successMessage' => 'Akun perusahaan berhasil dibuat. Silakan masuk saat fitur autentikasi tersedia.',
            'unavailableMessage' => 'Pendaftaran belum dapat diproses karena penyimpanan akun dan peran perusahaan belum tersedia. Silakan hubungi pengelola aplikasi.',
        ];
    }
}
