<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CheckVacancyFormRequest extends FormRequest
{
    public const EMPLOYMENT_TYPES = ['full_time' => 'Full Time', 'part_time' => 'Part Time'];

    public const WORK_ARRANGEMENTS = ['on_site' => 'On-site', 'hybrid' => 'Hybrid', 'shift' => 'Shift'];

    public const SHORT_TEXT_LIMIT = 255;

    public const DETAIL_LIMIT = 5000;

    protected $redirectRoute = 'employer.vacancies.create';

    public function rules(): array
    {
        $presence = $this->input('action') === 'submit' ? 'required' : 'nullable';
        $shortText = ['bail', $presence, 'string', 'max:'.self::SHORT_TEXT_LIMIT];
        $detail = ['bail', $presence, 'string', 'max:'.self::DETAIL_LIMIT];

        return [
            'action' => ['bail', 'required', 'string', Rule::in(['draft', 'submit'])],
            'title' => $shortText,
            'location' => $shortText,
            'employment_type' => ['bail', $presence, 'string', Rule::in(array_keys(self::EMPLOYMENT_TYPES))],
            'work_arrangement' => ['bail', $presence, 'string', Rule::in(array_keys(self::WORK_ARRANGEMENTS))],
            'description' => $detail,
            'requirements' => $detail,
            'qualifications' => $detail,
        ];
    }

    public function attributes(): array
    {
        return [
            'title' => 'nama posisi',
            'location' => 'lokasi kerja',
            'employment_type' => 'tipe pekerjaan',
            'work_arrangement' => 'sistem kerja',
            'description' => 'deskripsi pekerjaan',
            'requirements' => 'persyaratan',
            'qualifications' => 'kualifikasi',
        ];
    }

    public function messages(): array
    {
        return [
            'required' => 'Kolom :attribute wajib diisi.',
            'string' => 'Kolom :attribute harus berupa teks.',
            'max.string' => 'Kolom :attribute maksimal :max karakter.',
            'employment_type.in' => 'Pilih tipe pekerjaan yang tersedia.',
            'work_arrangement.in' => 'Pilih sistem kerja yang tersedia.',
            'action.*' => 'Pilih Simpan Draft atau Ajukan Lowongan.',
        ];
    }
}
