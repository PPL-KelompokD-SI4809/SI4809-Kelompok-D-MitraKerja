<?php

namespace App\Support;

use App\Models\JobSeekerProfileDetail;
use App\Models\User;
use Illuminate\Support\Facades\Schema;

class JobSeekerProfileView
{
    public static function data(User $user): array
    {
        $detailsAvailable = Schema::hasTable('job_seeker_profile_details');
        $sections = self::availableSections($detailsAvailable);

        $details = $detailsAvailable ? $user->jobSeekerProfileDetail()->first() : null;
        $careerAvailable = $detailsAvailable && Schema::hasColumns('job_seeker_profile_details', JobSeekerProfileDetail::CAREER_COLUMNS);
        $hasCv = JobSeekerCv::exists($details?->cv_path);
        $profileSections = [];

        if ($careerAvailable) {
            $profileSections['preferences'] = ['Preferensi Kerja', 'Posisi, lokasi tujuan, dan cara kerja yang Anda inginkan.', 'preferences', filled($details?->job_preferences)];
        }

        if ($detailsAvailable) {
            $profileSections += self::entrySections($sections, $details);
            $profileSections['cv'] = ['CV', 'Unggah CV dalam format PDF untuk melamar pekerjaan.', 'cv', $hasCv];
        }

        return [
            'user' => $user,
            'details' => $details,
            'detailsAvailable' => $detailsAvailable,
            'careerAvailable' => $careerAvailable,
            'photoAvailable' => Schema::hasColumn('users', 'profile_photo_path'),
            'pronounsAvailable' => $detailsAvailable && Schema::hasColumn('job_seeker_profile_details', 'pronouns'),
            'residenceDetailsAvailable' => $detailsAvailable && Schema::hasColumn('job_seeker_profile_details', 'residence_details'),
            'contactAvailable' => $detailsAvailable && Schema::hasColumn('job_seeker_profile_details', 'contact_details'),
            'sections' => $sections,
            'profileSections' => $profileSections,
            'hasCv' => $hasCv,
        ];
    }

    private static function availableSections(bool $detailsAvailable): array
    {
        $sections = JobSeekerSections::SECTIONS;
        if ($detailsAvailable) {
            $sections = array_intersect_key($sections, array_flip(Schema::getColumnListing('job_seeker_profile_details')));
        }

        return $sections;
    }

    private static function entrySections(array $sections, ?JobSeekerProfileDetail $details): array
    {
        $profileSections = [];

        foreach ([
            'skills' => 'Keahlian, alat, atau teknologi yang Anda kuasai.',
            'experience' => 'Pekerjaan, magang, dan peran yang pernah Anda jalani.',
            'education' => 'Institusi pendidikan, jenjang, dan jurusan Anda.',
            'certifications' => 'Sertifikat kompetensi, kursus, atau pelatihan yang pernah diikuti.',
            'projects' => 'Karya, proyek, dan keterampilan yang digunakan.',
            'languages' => 'Bahasa yang dikuasai beserta tingkat kemampuannya.',
            'activities' => 'Peran di organisasi atau kegiatan kerelawanan.',
        ] as $key => $description) {
            if (isset($sections[$key])) {
                $profileSections[$key] = [$sections[$key][0], $description, $key, filled($details?->{$key})];
            }
        }

        return $profileSections;
    }

    public static function homeUrl(): string
    {
        return route('home').'#lengkapi-profil';
    }
}
