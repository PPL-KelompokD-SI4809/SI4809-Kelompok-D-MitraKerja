<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateCompanyProfileRequest;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class CompanyProfileController extends Controller
{
    public function edit(Request $request): View|Response
    {
        $user = $request->user();

        try {
            $profile = $user->companyProfile()->first();
        } catch (QueryException $exception) {
            $this->logDatabaseError('Gagal membaca profil perusahaan.', $user, $exception);

            return response()->view('profile.company', ['profileUnavailable' => true], 503);
        }

        return view('profile.company', ['profile' => $profile]);
    }

    public function update(UpdateCompanyProfileRequest $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validated();
        $fromDashboard = $request->input('profile_editor') === 'dashboard-employer';
        $destination = $fromDashboard ? 'dashboard.employer' : 'employer.profile.edit';

        try {
            $user->companyProfile()->upsert([$validated], ['user_id'], array_keys($validated));
        } catch (QueryException $exception) {
            $this->logDatabaseError('Gagal menyimpan profil perusahaan.', $user, $exception);

            return redirect()->route($destination)
                ->withInput($fromDashboard ? $validated + ['profile_editor' => 'dashboard-employer'] : $validated)
                ->withErrors(['profile' => 'Profil perusahaan gagal disimpan. Silakan coba lagi.']);
        }

        return redirect()->route($destination)
            ->with('status', 'Profil perusahaan berhasil disimpan.');
    }

    public function updateContact(UpdateCompanyProfileRequest $request): RedirectResponse
    {
        $user = $request->user();

        try {
            $profile = $user->companyProfile()->first();
            if ($profile === null) {
                return redirect()->route('dashboard.employer')
                    ->withErrors(['profile' => 'Lengkapi profil perusahaan terlebih dahulu.'], 'companyContact');
            }

            $profile->forceFill($request->validated())->save();
        } catch (QueryException $exception) {
            $this->logDatabaseError('Gagal menyimpan kontak perusahaan.', $user, $exception);

            return redirect()->route('dashboard.employer')->withInput()
                ->withErrors(['profile' => 'Kontak perusahaan gagal disimpan. Silakan coba lagi.'], 'companyContact');
        }

        return redirect()->route('dashboard.employer')->with('status', 'Info kontak perusahaan berhasil disimpan.');
    }

    private function logDatabaseError(string $message, User $user, QueryException $exception): void
    {
        Log::warning($message, [
            'user_id' => $user->id,
            'database_code' => $exception->getCode(),
        ]);
    }
}
