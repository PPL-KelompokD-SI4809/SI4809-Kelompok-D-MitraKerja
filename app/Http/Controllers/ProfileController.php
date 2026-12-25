<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateJobSeekerProfileRequest;
use App\Models\JobApplication;
use App\Models\JobSeekerProfileDetail;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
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
            'bannerAvailable' => Schema::hasColumn('users', 'profile_banner_path'),
            'contactAvailable' => $profile['detailsAvailable'] && Schema::hasColumn('job_seeker_profile_details', 'contact_details'),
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

        $sections = JobSeekerProfileDetailController::SECTIONS;
        if ($detailsAvailable) {
            $sections = array_intersect_key($sections, array_flip(Schema::getColumnListing('job_seeker_profile_details')));
        }

        return [
            'user' => $user,
            'photoAvailable' => Schema::hasColumn('users', 'profile_photo_path'),
            'detailsAvailable' => $detailsAvailable,
            'careerAvailable' => $detailsAvailable && Schema::hasColumns('job_seeker_profile_details', JobSeekerProfileDetail::CAREER_COLUMNS),
            'pronounsAvailable' => $detailsAvailable && Schema::hasColumn('job_seeker_profile_details', 'pronouns'),
            'residenceDetailsAvailable' => $detailsAvailable && Schema::hasColumn('job_seeker_profile_details', 'residence_details'),
            'details' => $detailsAvailable ? JobSeekerProfileDetail::where('user_id', $user->id)->first() : null,
            'sections' => $sections,
        ];
    }

    public function updateJobSeeker(UpdateJobSeekerProfileRequest $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validated();
        $introduction = Arr::only($validated, ['headline', 'about', 'residence', 'pronouns', 'residence_details']);

        if (array_key_exists('residence_details', $introduction)) {
            $location = array_filter($introduction['residence_details'] ?? [], fn ($value) => filled($value));
            $introduction['residence_details'] = $location ?: null;
            if ($location !== []) {
                $introduction['residence'] = null;
            }
        } elseif (array_key_exists('residence', $introduction)
            && Schema::hasColumn('job_seeker_profile_details', 'residence_details')) {
            $introduction['residence_details'] = null;
        }

        if ($introduction !== [] && ! Schema::hasColumns('job_seeker_profile_details', array_keys($introduction))) {
            throw ValidationException::withMessages(['name' => 'Sebagian data profil belum dapat disimpan. Silakan coba lagi.']);
        }

        try {
            DB::transaction(function () use ($request, $validated, $introduction) {
                if ($introduction !== []) {
                    JobSeekerProfileDetail::saveFor($request->user(), $introduction);
                }

                $request->user()->updateProfile(['name' => $validated['name']]);
            }, 3);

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

            $destination = $request->input('profile_editor') === 'dashboard-intro' ? 'dashboard.job_seeker' : 'jobseeker.profile.edit';

            return redirect()->route($destination)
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
