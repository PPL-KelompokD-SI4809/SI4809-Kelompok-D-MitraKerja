<?php

namespace App\Http\Requests;

use App\Http\Controllers\JobSeekerProfileDetailController;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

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
        $fields = JobSeekerProfileDetailController::SECTIONS[(string) $this->route('section')][1];

        $rules = [
            'items' => $this->input('profile_editor') === 'dashboard-sections'
                ? ['required', 'array', 'size:1']
                : ['sometimes', 'array', 'max:30'],
            'items.*' => ['array:'.implode(',', array_keys($fields))],
        ];

        foreach ($fields as $field => $definition) {
            $path = 'items.*.'.$field;
            $type = $definition[1] ?? 'text';
            $rules[$path] = [
                ($definition['optional'] ?? false) ? 'nullable' : 'required',
                ...$this->fieldValueRules($type, $definition),
            ];

            if ($type === 'skills') {
                $rules[$path.'.*'] = ['required', 'string', 'max:160', Rule::in($this->availableProfileSkillNames())];
            }
        }

        $this->applyPeriodRules($rules, $fields);

        return $rules;
    }

    /**
     * @param  array<int|string, mixed>  $definition
     * @return list<mixed>
     */
    private function fieldValueRules(string $type, array $definition): array
    {
        return match ($type) {
            'select' => ['string', Rule::in(array_keys($definition['options']))],
            'year' => ['integer', 'min:1900', 'max:'.now()->year],
            'month' => ['date_format:Y-m', 'after_or_equal:1900-01', 'before_or_equal:'.now()->format('Y-m')],
            'url' => ['string', 'max:255', 'url:http,https'],
            'textarea' => ['string', 'max:500'],
            'skills' => ['array', 'list', 'max:30'],
            default => ['string', 'max:160'],
        };
    }

    /**
     * @return list<string>
     */
    private function availableProfileSkillNames(): array
    {
        $detail = $this->user()->jobSeekerProfileDetail;

        return collect($detail?->skills ?? [])
            ->pluck('name')
            ->merge(collect($detail?->projects ?? [])->pluck('skills')->flatten())
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    /**
     * @param  array<string, mixed>  $rules
     * @param  array<string, array<int|string, mixed>>  $fields
     */
    private function applyPeriodRules(array &$rules, array $fields): void
    {
        if (isset($fields['started_month'], $fields['ended_month'])) {
            $rules['items.*.started_month'][] = 'required_with:items.*.ended_month';
            $rules['items.*.ended_month'][] = 'after_or_equal:items.*.started_month';
        }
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
        foreach ($fields as $field => [$label]) {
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
            'items.required' => 'Isi satu entri untuk ditambahkan.',
            'items.size' => 'Tambahkan satu entri dalam satu kali simpan.',
            'items.max' => 'Maksimal 30 entri per bagian.',
            'items.array' => 'Format daftar entri tidak valid.',
            'items.*.array' => 'Format entri tidak valid.',
            'items.*.*.required' => 'Kolom :attribute wajib diisi.',
            'items.*.*.string' => 'Kolom :attribute harus berupa teks.',
            'items.*.*.in' => 'Pilih :attribute yang tersedia.',
            'items.*.skills.*.in' => 'Pilih keterampilan yang sudah ada di profil.',
            'items.*.*.url' => 'Tautan harus diawali https:// atau http://.',
            'items.*.started_month.required_with' => 'Isi bulan mulai jika bulan selesai diisi.',
            'items.*.ended_month.after_or_equal' => 'Bulan selesai harus sama atau setelah bulan mulai.',
        ];
    }
}
