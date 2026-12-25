<?php

namespace App\Http\Requests;

use App\Enums\UserRole;
use App\Models\JobSeekerProfileDetail;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class UpdateJobSeekerProfileRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && $user->role === UserRole::JOB_SEEKER->value;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $pronounOptions = JobSeekerProfileDetail::PRONOUN_OPTIONS;
        $pronouns = $this->input('pronouns');

        if (is_string($pronouns) && ! in_array($pronouns, $pronounOptions, true)
            && Schema::hasColumn('job_seeker_profile_details', 'pronouns')) {
            $savedPronouns = $this->user()->jobSeekerProfileDetail()->value('pronouns');
            if ($pronouns === $savedPronouns) {
                $pronounOptions[] = $savedPronouns;
            }
        }

        return [
            'name' => ['required', 'string', 'max:255'],
            'pronouns' => ['sometimes', 'nullable', 'string', 'max:40', Rule::in($pronounOptions)],
            'headline' => ['sometimes', 'nullable', 'string', 'max:120'],
            'about' => ['sometimes', 'nullable', 'string', 'max:800'],
            'residence' => ['sometimes', 'nullable', 'string', 'max:100'],
            'residence_details' => ['sometimes', 'nullable', 'array:province,city,district,postal_code'],
            'residence_details.province' => ['required_with:residence_details.city,residence_details.district,residence_details.postal_code', 'nullable', 'string', 'max:100'],
            'residence_details.city' => ['required_with:residence_details.province,residence_details.district,residence_details.postal_code', 'nullable', 'string', 'max:100'],
            'residence_details.district' => ['nullable', 'string', 'max:100'],
            'residence_details.postal_code' => ['nullable', 'string', 'regex:/^[0-9]{5}$/D'],
        ];
    }

    /**
     * Get custom error messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama lengkap wajib diisi.',
            'name.string' => 'Nama lengkap harus berupa teks.',
            'name.max' => 'Nama lengkap maksimal 255 karakter.',
            'pronouns.string' => 'Kata ganti harus berupa teks.',
            'pronouns.max' => 'Kata ganti maksimal 40 karakter.',
            'pronouns.in' => 'Pilih kata ganti yang tersedia.',
            'headline.string' => 'Judul profesional harus berupa teks.',
            'headline.max' => 'Judul profesional maksimal 120 karakter.',
            'about.string' => 'Ringkasan profil harus berupa teks.',
            'about.max' => 'Ringkasan profil maksimal 800 karakter.',
            'residence.string' => 'Domisili harus berupa teks.',
            'residence.max' => 'Domisili maksimal 100 karakter.',
            'residence_details.array' => 'Format domisili tidak valid.',
            'residence_details.province.required_with' => 'Isi provinsi untuk melengkapi domisili.',
            'residence_details.city.required_with' => 'Isi kabupaten atau kota untuk melengkapi domisili.',
            'residence_details.*.string' => 'Isian domisili harus berupa teks.',
            'residence_details.*.max' => 'Isian domisili maksimal 100 karakter.',
            'residence_details.postal_code.regex' => 'Kode pos harus terdiri dari 5 angka.',
        ];
    }
}
