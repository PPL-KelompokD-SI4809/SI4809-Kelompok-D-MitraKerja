<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateCompanyProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isEmployer() ?? false;
    }

    public function rules(): array
    {
        return [
            'company_name' => ['required', 'string', 'max:255'],
            'industry' => ['required', 'string', 'max:255'],
            'address' => ['required', 'string', 'max:500'],
            'contact_email' => ['nullable', 'string', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^\+?(?=(?:[ ().-]*[0-9]){7})[0-9 ().-]+$/D'],
            'website' => ['nullable', 'string', 'url:http,https', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'company_name' => 'nama perusahaan',
            'industry' => 'bidang usaha',
            'address' => 'alamat perusahaan',
            'contact_email' => 'email perusahaan',
            'phone' => 'nomor telepon',
            'website' => 'situs web',
            'description' => 'deskripsi perusahaan',
        ];
    }

    public function messages(): array
    {
        return [
            'required' => 'Kolom :attribute wajib diisi.',
            'string' => 'Kolom :attribute harus berupa teks.',
            'max.string' => 'Kolom :attribute maksimal :max karakter.',
            'contact_email.email' => 'Masukkan alamat email perusahaan yang valid.',
            'phone.regex' => 'Masukkan nomor telepon yang valid.',
            'website.url' => 'Masukkan URL situs web yang dimulai dengan https:// atau http://.',
        ];
    }
}
