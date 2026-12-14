<?php

namespace App\Http\Requests;

use App\Enums\EmploymentType;
use App\Enums\WorkArrangement;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FilterVacanciesRequest extends FormRequest
{
    protected $redirectRoute = 'vacancies.search';

    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'location' => ['nullable', 'string', 'max:255'],
            'employment_type' => ['nullable', 'string', Rule::in(EmploymentType::values())],
            'work_arrangement' => ['nullable', 'string', Rule::in(WorkArrangement::values())],
        ];
    }

    public function attributes(): array
    {
        return [
            'q' => 'kata kunci',
            'location' => 'lokasi',
            'employment_type' => 'tipe pekerjaan',
            'work_arrangement' => 'sistem kerja',
        ];
    }

    public function messages(): array
    {
        return [
            'string' => 'Kolom :attribute harus berupa teks.',
            'max' => 'Kolom :attribute maksimal :max karakter.',
            'in' => 'Pilihan :attribute tidak valid.',
        ];
    }
}
