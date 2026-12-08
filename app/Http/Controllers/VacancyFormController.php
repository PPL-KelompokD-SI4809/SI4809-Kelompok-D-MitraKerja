<?php

namespace App\Http\Controllers;

use App\Http\Requests\CheckVacancyFormRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class VacancyFormController extends Controller
{
    public function create(): View
    {
        return view('vacancies.create', [
            'employmentTypes' => CheckVacancyFormRequest::EMPLOYMENT_TYPES,
            'workArrangements' => CheckVacancyFormRequest::WORK_ARRANGEMENTS,
            'shortTextLimit' => CheckVacancyFormRequest::SHORT_TEXT_LIMIT,
            'detailLimit' => CheckVacancyFormRequest::DETAIL_LIMIT,
        ]);
    }

    public function check(CheckVacancyFormRequest $request): RedirectResponse
    {
        $notice = match ($request->validated('action')) {
            'draft' => 'Isian telah diperiksa. Penyimpanan draft belum tersedia.',
            'submit' => 'Isian sudah lengkap. Pengiriman untuk verifikasi belum tersedia.',
        };

        return redirect()->route('employer.vacancies.create')
            ->withInput($request->safe()->except('action'))
            ->with('vacancy_form_notice', $notice);
    }
}
