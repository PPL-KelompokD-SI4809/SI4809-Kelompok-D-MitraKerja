<?php

namespace App\Http\Requests;

use App\Http\Controllers\JobSeekerProfileDetailController;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateJobSeekerProfileSectionRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $section = $this->route('section');

        return ($this->user()?->isJobSeeker() ?? false)
            && is_string($section)
            && array_key_exists($section, JobSeekerProfileDetailController::SECTIONS);
    }

    /**
     * Prepare the data for validation and bind the section-specific error bag.
     */
    protected function prepareForValidation(): void
    {
        $section = (string) $this->route('section');
        if (array_key_exists($section, JobSeekerProfileDetailController::SECTIONS)) {
            $this->errorBag = $section;
        }

        $items = $this->input('items');
        if (is_array($items)) {
            $this->merge(['items' => array_values($items)]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $section = (string) $this->route('section');
        $fields = JobSeekerProfileDetailController::SECTIONS[$section][1];

        $rules = [
            'items' => ['sometimes', 'array', 'max:30'],
            'items.*' => ['array:'.implode(',', array_keys($fields))],
        ];

        foreach (array_keys($fields) as $field) {
            $rules['items.*.'.$field] = ['required', 'string', 'max:160'];
        }

        return $rules;
    }

    /**
     * Get custom attribute names for validator errors.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        $section = (string) $this->route('section');
        $fields = JobSeekerProfileDetailController::SECTIONS[$section][1];

        $attributes = [];
        foreach ($fields as $field => $label) {
            $attributes['items.*.'.$field] = strtolower($label);
        }

        return $attributes;
    }

    /**
     * Get custom error messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'items.max' => 'Maksimal 30 entri per bagian.',
            'items.array' => 'Format daftar entri tidak valid.',
            'items.*.array' => 'Format entri tidak valid.',
            'items.*.*.required' => 'Kolom :attribute wajib diisi.',
            'items.*.*.string' => 'Kolom :attribute harus berupa teks.',
            'items.*.*.max' => 'Kolom :attribute maksimal 160 karakter.',
        ];
    }
}
