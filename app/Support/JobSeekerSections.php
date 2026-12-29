<?php

namespace App\Support;

class JobSeekerSections
{
    public const LANGUAGES = [
        'id' => 'Bahasa Indonesia', 'en' => 'Bahasa Inggris', 'ar' => 'Bahasa Arab',
        'zh' => 'Bahasa Mandarin', 'ja' => 'Bahasa Jepang', 'ko' => 'Bahasa Korea',
        'de' => 'Bahasa Jerman', 'fr' => 'Bahasa Prancis', 'es' => 'Bahasa Spanyol',
        'ms' => 'Bahasa Melayu', 'nl' => 'Bahasa Belanda', 'th' => 'Bahasa Thai',
        'vi' => 'Bahasa Vietnam', 'jv' => 'Bahasa Jawa', 'su' => 'Bahasa Sunda',
        'bjn' => 'Bahasa Banjar', 'min' => 'Bahasa Minangkabau', 'ban' => 'Bahasa Bali',
        'bisindo' => 'BISINDO', 'sibi' => 'SIBI',
    ];

    private const BASE_LEVELS = ['Dasar' => 'Dasar', 'Menengah' => 'Menengah', 'Mahir' => 'Mahir'];

    public const LEVELS = [
        ...self::BASE_LEVELS,
        'Penutur asli atau bilingual' => 'Penutur asli atau bilingual',
    ];

    public const EDUCATION_LEVELS = ['SMA/SMK' => 'SMA/SMK', 'Diploma' => 'Diploma', 'S1' => 'S1', 'S2' => 'S2', 'S3' => 'S3'];

    public const SKILL_LEVELS = [...self::BASE_LEVELS, 'Ahli' => 'Ahli'];

    private const DATES = [
        'started_month' => ['Bulan mulai', 'month', 'optional' => true],
        'ended_month' => ['Bulan selesai', 'month', 'optional' => true, 'hint' => 'Kosongkan jika masih berlangsung.'],
    ];

    public const SECTIONS = [
        'education' => ['Riwayat Pendidikan', [
            'school' => ['Nama institusi'],
            'program' => ['Program atau jurusan'],
            'education_level' => ['Jenjang pendidikan', 'select', 'options' => self::EDUCATION_LEVELS, 'optional' => true],
            'graduation_year' => ['Tahun lulus', 'year', 'optional' => true],
        ]],
        'experience' => ['Pengalaman Kerja', [
            'company' => ['Nama perusahaan'],
            'position' => ['Posisi'],
            'experience_type' => ['Jenis pengalaman', 'select', 'options' => [
                'employment' => 'Pekerjaan', 'internship' => 'Magang', 'freelance' => 'Pekerja lepas', 'apprenticeship' => 'Pemagangan kerja',
            ], 'optional' => true],
            ...self::DATES,
        ]],
        'skills' => ['Keterampilan', [
            'name' => ['Nama keterampilan'],
            'level' => ['Tingkat keterampilan', 'select', 'options' => self::SKILL_LEVELS, 'optional' => true],
        ]],
        'certifications' => ['Sertifikasi & Pelatihan', [
            'name' => ['Nama sertifikasi atau pelatihan'],
            'issuer' => ['Penerbit atau penyelenggara'],
            'credential_type' => ['Jenis', 'select', 'options' => ['certification' => 'Sertifikasi', 'training' => 'Pelatihan']],
            'year' => ['Tahun diperoleh', 'year', 'optional' => true],
            'url' => ['Tautan bukti', 'url', 'optional' => true, 'full_width' => true],
        ]],
        'projects' => ['Proyek & Portofolio', [
            'name' => ['Nama proyek'],
            'role' => ['Peran dalam proyek', 'text', 'optional' => true],
            'year' => ['Tahun', 'year', 'optional' => true],
            'url' => ['Tautan proyek', 'url', 'optional' => true],
            'description' => ['Hasil atau kontribusi', 'textarea', 'optional' => true],
            'skills' => ['Keterampilan yang digunakan', 'skills', 'optional' => true],
        ]],
        'languages' => ['Bahasa', [
            'language_code' => ['Bahasa', 'select', 'options' => self::LANGUAGES],
            'level' => ['Tingkat kemampuan', 'select', 'options' => self::LEVELS],
        ]],
        'activities' => ['Organisasi & Relawan', [
            'name' => ['Nama organisasi atau kegiatan'],
            'role' => ['Peran'],
            'activity_type' => ['Jenis kegiatan', 'select', 'options' => ['organization' => 'Organisasi', 'volunteer' => 'Relawan'], 'full_width' => true],
            ...self::DATES,
            'description' => ['Kontribusi', 'textarea', 'optional' => true],
        ]],
    ];
}
