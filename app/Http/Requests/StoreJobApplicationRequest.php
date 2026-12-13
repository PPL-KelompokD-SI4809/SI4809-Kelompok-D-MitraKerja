<?php

namespace App\Http\Requests;

use App\Models\JobApplication;
use App\Models\JobVacancy;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreJobApplicationRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->isJobSeeker() ?? false;
    }

    /**
     * Merge route vacancy parameter when applying via vacancy-scoped URL.
     */
    protected function prepareForValidation(): void
    {
        $routeVacancy = $this->route('vacancy');
        if ($routeVacancy !== null && ! $this->has('job_vacancy_id')) {
            $this->merge([
                'job_vacancy_id' => $routeVacancy instanceof JobVacancy ? $routeVacancy->id : $routeVacancy,
            ]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'job_vacancy_id' => ['required', 'integer', 'exists:job_vacancies,id'],
            'cover_letter' => ['nullable', 'string', 'max:2000'],
            'job_seeker_id' => ['prohibited'],
            'status' => ['prohibited'],
            'submitted_at' => ['prohibited'],
        ];
    }

    /**
     * Validate vacancy eligibility, ownership isolation, and anti-duplication.
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->has('job_vacancy_id')) {
                    return;
                }

                $user = $this->user();
                $vacancyId = (int) $this->input('job_vacancy_id');
                $vacancy = JobVacancy::query()->find($vacancyId);

                if (! $vacancy || ! $vacancy->isActive()) {
                    $validator->errors()->add(
                        'job_vacancy_id',
                        'Lowongan tidak tersedia untuk menerima lamaran.'
                    );

                    return;
                }

                if ($user !== null && $vacancy->employer_id === $user->id) {
                    $validator->errors()->add(
                        'job_vacancy_id',
                        'Anda tidak dapat melamar pada lowongan yang Anda buat sendiri.'
                    );

                    return;
                }

                if ($user !== null && JobApplication::query()
                    ->where('job_vacancy_id', $vacancyId)
                    ->where('job_seeker_id', $user->id)
                    ->exists()) {
                    $validator->errors()->add(
                        'job_vacancy_id',
                        'Anda sudah mengirimkan lamaran untuk lowongan ini.'
                    );
                }
            },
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
            'job_vacancy_id.required' => 'Lowongan yang dilamar wajib dipilih.',
            'job_vacancy_id.integer' => 'Lowongan yang dipilih tidak valid.',
            'job_vacancy_id.exists' => 'Lowongan yang dipilih tidak ditemukan.',
            'cover_letter.string' => 'Catatan lamaran harus berupa teks yang valid.',
            'cover_letter.max' => 'Catatan lamaran maksimal :max karakter.',
            'job_seeker_id.prohibited' => 'Identitas pelamar ditetapkan otomatis oleh sistem.',
            'status.prohibited' => 'Status awal lamaran ditetapkan otomatis oleh sistem.',
            'submitted_at.prohibited' => 'Waktu pengajuan lamaran ditetapkan otomatis oleh sistem.',
        ];
    }
}
