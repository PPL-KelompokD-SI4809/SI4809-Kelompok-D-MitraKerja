<?php

namespace App\Support;

use App\Enums\EmploymentType;
use App\Enums\WorkArrangement;
use App\Models\JobVacancy;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class VacancyDraftValidation
{
    public function validateSubmission(JobVacancy $vacancy): void
    {
        $data = Arr::except($vacancy->attributesToArray(), ['employer_id', 'status']);
        $data['experience_requirements'] ??= [
            ['field' => $vacancy->experience_field, 'months' => $vacancy->experience_months],
        ];

        $languageLevelMessage = 'Pilih tingkat kemampuan untuk setiap bahasa.';

        Validator::make(
            $data,
            $this->completeRules($data['languages'] ?? null),
            $this->workTypeMessages() + [
                'required' => 'Kolom :attribute wajib diisi.',
                'language_levels.required' => $languageLevelMessage,
                'language_levels.size' => $languageLevelMessage,
            ],
            [
                'position' => 'posisi pekerjaan',
                'location' => 'lokasi kerja',
                'description' => 'deskripsi pekerjaan',
                'required_skills' => 'keterampilan wajib',
                'languages' => 'bahasa',
                'language_levels.*' => 'tingkat kemampuan bahasa',
                'experience_requirements' => 'pengalaman kerja',
                'experience_requirements.*.field' => 'pengalaman yang relevan',
                'experience_requirements.*.months' => 'minimal pengalaman',
                'education_level' => 'pendidikan minimal',
                'education_field' => 'bidang pendidikan',
            ],
        )->validate();
    }

    public function validatedData(Request $request, bool $complete = false): array
    {
        return $request->validate(
            $complete ? $this->completeRules($request->input('languages')) : $this->draftRules(),
            $this->workTypeMessages(),
        );
    }

    private function draftRules(): array
    {
        $optionalText = ['sometimes', 'nullable', 'string', 'max:255'];
        $optionalLongText = ['sometimes', 'nullable', 'string', 'max:10000'];
        $optionalList = ['sometimes', 'nullable', 'array', 'max:30'];
        $listEntry = ['required', 'string', 'max:100'];
        $months = ['integer', 'min:0', 'max:600'];

        return [
            'position' => $optionalText,
            'description' => $optionalLongText,
            'location' => $optionalText,
            'requirements' => $optionalLongText,
            'qualifications' => $optionalLongText,
            'required_skills' => $optionalList,
            'required_skills.*' => $listEntry,
            'preferred_skills' => $optionalList,
            'preferred_skills.*' => $listEntry,
            'languages' => $optionalList,
            'languages.*' => $listEntry,
            'language_levels' => $optionalList,
            'language_levels.*' => ['nullable', 'in:Dasar,Menengah,Mahir,Penutur asli atau bilingual'],
            'experience_months' => ['sometimes', 'nullable', ...$months],
            'experience_field' => $optionalText,
            'experience_requirements' => $optionalList,
            'experience_requirements.*.field' => ['required', 'string', 'max:255'],
            'experience_requirements.*.months' => ['required', ...$months],
            'education_level' => ['sometimes', 'nullable', 'in:SMA/SMK,Diploma,S1,S2,S3'],
            'education_field' => $optionalText,
            'employment_type' => ['sometimes', 'nullable', 'string', Rule::in(EmploymentType::values())],
            'work_arrangement' => ['sometimes', 'nullable', 'string', Rule::in(WorkArrangement::values())],
            'employer_id' => ['prohibited'],
            'status' => ['prohibited'],
        ];
    }

    public function prepareLists(Request $request): void
    {
        foreach (['required_skills', 'preferred_skills', 'languages'] as $field) {
            if ($request->has($field) && is_string($request->input($field))) {
                $entries = array_map('trim', explode(',', $request->input($field)));
                $request->merge([$field => array_values(array_filter($entries, fn (string $entry) => $entry !== ''))]);
            }
        }
    }

    private function completeRules(mixed $languages): array
    {
        $rules = $this->draftRules();
        foreach ([
            'position', 'location', 'employment_type', 'work_arrangement', 'description', 'required_skills',
            'languages', 'language_levels', 'language_levels.*', 'experience_requirements', 'education_level', 'education_field',
        ] as $field) {
            $rules[$field] = [
                'required',
                ...array_filter($rules[$field], fn ($rule) => ! in_array($rule, ['sometimes', 'nullable'], true)),
            ];
        }
        $rules['language_levels'][] = 'size:'.count(is_array($languages) ? $languages : []);

        return $rules;
    }

    /**
     * Validation error messages for work type and arrangement selections.
     *
     * @return array<string, string>
     */
    private function workTypeMessages(): array
    {
        return [
            'employment_type.required' => 'Tipe pekerjaan wajib dipilih.',
            'employment_type.string' => 'Tipe pekerjaan harus berupa teks yang valid.',
            'employment_type.in' => 'Tipe pekerjaan yang dipilih tidak valid.',
            'work_arrangement.required' => 'Sistem kerja wajib dipilih.',
            'work_arrangement.string' => 'Sistem kerja harus berupa teks yang valid.',
            'work_arrangement.in' => 'Sistem kerja yang dipilih tidak valid.',
        ];
    }
}
