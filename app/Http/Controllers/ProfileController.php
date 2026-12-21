<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateJobSeekerProfileRequest;
use App\Models\JobApplication;
use App\Models\JobSeekerProfileDetail;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class ProfileController extends Controller
{
    private const PROFILE_UPDATED_MESSAGE = 'Profil berhasil diperbarui.';

    public function dashboardJobSeeker(Request $request): View
    {
        $profile = $this->jobSeekerProfile($request);
        $cvPath = $profile['details']?->cv_path;
        $applicationsAvailable = Schema::hasColumns('job_applications', JobApplication::CANDIDATE_COLUMNS);
        $applications = $applicationsAvailable
            ? JobApplication::query()
                ->select(JobApplication::CANDIDATE_COLUMNS)
                ->where('job_seeker_id', $request->user()->id)
                ->with([
                    'jobVacancy:id,employer_id,position,location',
                    'jobVacancy.employer:id,name',
                    'jobVacancy.employer.companyProfile:id,user_id,company_name',
                ])
                ->orderByRaw('status_updated_at IS NULL ASC')
                ->latest('status_updated_at')
                ->latest('id')
                ->take(5)
                ->get()
            : collect();

        return view('dashboard.job-seeker', $profile + [
            'hasCv' => $cvPath && Storage::disk('local')->exists($cvPath),
            'applicationsAvailable' => $applicationsAvailable,
            'applications' => $applications,
        ]);
    }

    public function editJobSeeker(Request $request): View
    {
        return view('profile.job-seeker', $this->jobSeekerProfile($request));
    }

    private function jobSeekerProfile(Request $request): array
    {
        $user = $request->user();
        $detailsAvailable = Schema::hasTable('job_seeker_profile_details');

        return [
            'user' => $user,
            'detailsAvailable' => $detailsAvailable,
            'details' => $detailsAvailable ? JobSeekerProfileDetail::where('user_id', $user->id)->first() : null,
            'sections' => JobSeekerProfileDetailController::SECTIONS,
        ];
    }

    public function updateJobSeeker(UpdateJobSeekerProfileRequest $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validated();

        try {
            DB::transaction(function () use ($request, $validated) {
                $request->user()->updateProfile($validated);
            });

            if ($request->wantsJson()) {
                return response()->json([
                    'message' => self::PROFILE_UPDATED_MESSAGE,
                    'user' => [
                        'id' => $request->user()->id,
                        'name' => $request->user()->name,
                        'email' => $request->user()->email,
                        'role' => $request->user()->role,
                    ],
                ]);
            }

            return redirect()->route('jobseeker.profile.edit')
                ->with('status', self::PROFILE_UPDATED_MESSAGE);
        } catch (Throwable $e) {
            Log::error('Gagal memperbarui data diri pencari kerja: '.$e->getMessage(), [
                'user_id' => $request->user()?->id,
                'exception' => $e,
            ]);

            if ($request->wantsJson()) {
                return response()->json([
                    'message' => 'Terjadi kesalahan saat menyimpan data diri.',
                ], 500);
            }

            return back()
                ->withInput()
                ->withErrors(['name' => 'Terjadi kesalahan saat menyimpan data diri. Silakan coba lagi.']);
        }
    }

    /**
     * Display the authenticated user's profile and stored role.
     */
    public function show(Request $request): JsonResponse
    {
        $user = $request->user() ?? Auth::user();

        if (! $user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        return response()->json([
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'role_label' => $user->roleEnum()?->label() ?? $user->role,
        ]);
    }

    /**
     * Update user profile information.
     *
     * The role is immutable and cannot be changed through standard profile updates.
     */
    public function update(Request $request): JsonResponse
    {
        $user = $request->user() ?? Auth::user();

        if (! $user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        // Reject any attempt to tamper with role via profile update
        if ($request->has('role') && $request->input('role') !== $user->role) {
            throw ValidationException::withMessages([
                'role' => ['Peran akun tidak dapat diubah melalui pembaruan profil.'],
            ]);
        }

        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
        ]);

        $user->update($validated);

        return response()->json([
            'message' => self::PROFILE_UPDATED_MESSAGE,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
            ],
        ]);
    }
}
