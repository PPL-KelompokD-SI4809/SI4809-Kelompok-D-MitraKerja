<?php

namespace App\Http\Requests;

use App\Enums\ApplicationStatus;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateApplicationStatusRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->isEmployer() ?? false;
    }

    protected function failedValidation(Validator $validator): void
    {
        if ($this->hasSession() && ! $this->expectsJson()) {
            $this->session()->flash('invalid_candidate_application', $this->route('application'));
        }

        parent::failedValidation($validator);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', 'string', Rule::in(ApplicationStatus::values())],
            'candidate_note' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * Get custom Indonesian validation messages.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'status.required' => 'Tahap seleksi wajib dipilih.',
            'status.string' => 'Format tahap seleksi tidak valid.',
            'status.in' => 'Tahap seleksi yang dipilih tidak termasuk daftar status yang diizinkan.',
            'candidate_note.string' => 'Catatan untuk kandidat harus berupa teks.',
            'candidate_note.max' => 'Catatan untuk kandidat maksimal 1000 karakter.',
        ];
    }
}
