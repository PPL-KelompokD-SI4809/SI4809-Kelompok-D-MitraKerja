<?php

namespace App\Http\Controllers;

use App\Enums\EmploymentType;
use App\Enums\WorkArrangement;
use App\Http\Requests\UpdateJobSeekerProfileSectionRequest;
use App\Models\JobSeekerProfileDetail;
use App\Support\JobSeekerCv;
use App\Support\JobSeekerProfileView;
use App\Models\User;
use App\Support\JobSeekerSections;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class JobSeekerProfileDetailController extends Controller
{
    public const SECTIONS = JobSeekerSections::SECTIONS;

    public function update(UpdateJobSeekerProfileSectionRequest $request, string $section): RedirectResponse|JsonResponse
    {
        $validated = $request->validated();
        $items = array_map(function (array $item) {
            foreach (['year', 'graduation_year'] as $year) {
                if (isset($item[$year])) {
                    $item[$year] = (int) $item[$year];
                }
            }
            if (isset($item['skills'])) {
                $item['skills'] = array_values(array_unique($item['skills']));
            }

            return array_filter($item, fn ($value) => $value !== null && $value !== []);
        }, array_values($validated['items'] ?? []));
        $fromDashboard = $request->input('profile_editor') === 'dashboard-sections';

        try {
            $detail = $fromDashboard
                ? $this->appendEntry($request->user(), $section, $items[0])
                : JobSeekerProfileDetail::saveFor($request->user(), [$section => $items]);
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            Log::warning('Gagal menyimpan bagian profil pencari kerja.', [
                'user_id' => $request->user()?->id,
                'section' => $section,
                'exception' => $exception->getMessage(),
            ]);

            if ($request->wantsJson()) {
                return response()->json([
                    'message' => self::SECTIONS[$section][0].' gagal disimpan.',
                ], 500);
            }

            return redirect($this->sectionUrl($request, $section))
                ->withInput($request->only('items', 'profile_editor', 'profile_origin'))
                ->withErrors(
                    ['items' => self::SECTIONS[$section][0].' gagal disimpan. Silakan coba lagi.'],
                    $section
                );
        }

        if ($request->wantsJson()) {
            return response()->json([
                'message' => self::SECTIONS[$section][0].' berhasil disimpan.',
                $section => $detail->{$section} ?? [],
            ]);
        }

        return $this->saved($request, $section, self::SECTIONS[$section][0].' berhasil disimpan.');
    }

    private function appendEntry(User $user, string $section, array $entry): JobSeekerProfileDetail
    {
        return DB::transaction(function () use ($user, $section, $entry) {
            User::query()->lockForUpdate()->findOrFail($user->id);
            $detail = JobSeekerProfileDetail::firstOrNew(['user_id' => $user->id]);
            $items = $detail->{$section} ?? [];

            if (count($items) >= 30) {
                throw ValidationException::withMessages(['items' => 'Maksimal 30 entri per bagian.'])->errorBag($section);
            }

            $items[] = $entry;
            $detail->fill([$section => $items])->save();

            return $detail;
        }, 3);
    }

    public function updateAbout(Request $request): RedirectResponse
    {
        $about = $request->validateWithBag('about', [
            'about' => ['present', 'nullable', 'string', 'max:800'],
        ], [
            'about.string' => 'Ringkasan profil harus berupa teks.',
            'about.max' => 'Ringkasan profil maksimal 800 karakter.',
        ]);

        return $this->saveCareerSection($request, 'about', $about, 'Tentang Saya berhasil disimpan.');
    }

    public function updatePreferences(Request $request): RedirectResponse
    {
        $employmentTypes = EmploymentType::values();
        $workArrangements = WorkArrangement::values();
        $validated = $request->validateWithBag('preferences', [
            'position' => ['present', 'nullable', 'string', 'max:120'],
            'location' => ['present', 'nullable', 'string', 'max:100'],
            'employment_types' => ['sometimes', 'array', 'max:'.count($employmentTypes)],
            'employment_types.*' => ['required', 'string', 'distinct', Rule::in($employmentTypes)],
            'work_arrangements' => ['sometimes', 'array', 'max:'.count($workArrangements)],
            'work_arrangements.*' => ['required', 'string', 'distinct', Rule::in($workArrangements)],
        ], [
            'string' => 'Kolom :attribute harus berupa teks.',
            'max' => 'Nilai :attribute melebihi batas.',
            'array' => 'Pilihan :attribute tidak valid.',
            'in' => 'Pilihan :attribute tidak valid.',
            'distinct' => 'Pilihan :attribute hanya boleh dipilih sekali.',
        ], [
            'position' => 'posisi yang diminati',
            'location' => 'kota tujuan',
            'employment_types' => 'tipe pekerjaan',
            'employment_types.*' => 'tipe pekerjaan',
            'work_arrangements' => 'sistem kerja',
            'work_arrangements.*' => 'sistem kerja',
        ]);

        $preferences = array_filter([
            'position' => $validated['position'],
            'location' => $validated['location'],
            'employment_types' => array_values($validated['employment_types'] ?? []),
            'work_arrangements' => array_values($validated['work_arrangements'] ?? []),
        ], fn ($value) => $value !== null && $value !== [] && $value !== '');

        return $this->saveCareerSection($request, 'preferences', [
            'job_preferences' => $preferences ?: null,
        ], 'Preferensi Kerja berhasil disimpan.');
    }

    public function updateContact(Request $request): RedirectResponse
    {
        abort_unless(Schema::hasColumn('job_seeker_profile_details', 'contact_details'), 503);

        $contact = $request->validateWithBag('contact', [
            'contact_website' => ['nullable', 'string', 'url:http,https', 'max:255'],
            'contact_phone' => ['nullable', 'string', 'max:25', 'regex:/^\+?[0-9](?:[0-9 ().-]*[0-9])?$/D'],
            'contact_phone_type' => ['nullable', 'string', Rule::in(JobSeekerProfileDetail::PHONE_TYPES)],
            'contact_address' => ['nullable', 'string', 'max:220'],
        ], [
            'contact_website.url' => 'Masukkan tautan lengkap yang diawali https:// atau http://.',
            'contact_phone.regex' => 'Masukkan nomor telepon yang valid.',
            'contact_phone_type.in' => 'Pilih jenis nomor yang tersedia.',
        ], [
            'contact_website' => 'tautan portofolio',
            'contact_phone' => 'nomor telepon',
            'contact_phone_type' => 'jenis nomor',
            'contact_address' => 'alamat',
        ]);

        if (blank($contact['contact_phone'] ?? null)) {
            unset($contact['contact_phone_type']);
        }

        $contact = array_filter($contact, fn ($value) => filled($value));
        JobSeekerProfileDetail::saveFor($request->user(), ['contact_details' => $contact ?: null]);

        $destination = $request->input('profile_origin') === 'home' ? JobSeekerProfileView::homeUrl() : route('dashboard.job_seeker');

        return redirect($destination)->with('profile_contact_status', 'Info kontak berhasil diperbarui.');
    }

    private function saveCareerSection(Request $request, string $section, array $attributes, string $message): RedirectResponse
    {
        if (! Schema::hasColumns('job_seeker_profile_details', array_keys($attributes))) {
            throw ValidationException::withMessages(['section' => 'Penyimpanan bagian ini belum tersedia.'])->errorBag($section);
        }

        JobSeekerProfileDetail::saveFor($request->user(), $attributes);

        return $this->saved($request, $section, $message);
    }

    public function uploadCv(Request $request): RedirectResponse
    {
        $request->validateWithBag('cv', ['cv' => ['required', 'file', 'mimes:pdf', 'extensions:pdf', 'max:5120']], [
            'cv.required' => 'Pilih berkas CV.',
            'cv.mimes' => 'CV harus berupa PDF.',
            'cv.extensions' => 'Gunakan ekstensi .pdf.',
            'cv.max' => 'Ukuran CV maksimal 5 MB.',
        ]);

        $path = $request->file('cv')->store('job-seeker-cvs/'.$request->user()->id, 'local');
        if ($path === false) {
            throw ValidationException::withMessages(['cv' => 'CV gagal disimpan. Silakan coba lagi.'])->errorBag('cv');
        }

        try {
            $oldPath = $this->replaceCv($request->user(), $path);
        } catch (Throwable $error) {
            Storage::disk('local')->delete($path);
            throw $error;
        }

        if ($oldPath !== null) {
            Storage::disk('local')->delete($oldPath);
        }

        return $this->saved($request, 'cv', 'CV berhasil disimpan.');
    }

    public function downloadCv(Request $request): StreamedResponse
    {
        return $this->cvResponse($request, 'attachment');
    }

    public function previewCv(Request $request): StreamedResponse
    {
        return $this->cvResponse($request, 'inline');
    }

    private function cvResponse(Request $request, string $disposition): StreamedResponse
    {
        $path = JobSeekerProfileDetail::where('user_id', $request->user()->id)->value('cv_path');

        return JobSeekerCv::response($path, $disposition);
    }

    public function deleteCv(Request $request): RedirectResponse
    {
        $path = $this->replaceCv($request->user(), null);
        if ($path !== null) {
            Storage::disk('local')->delete($path);
        }

        return $this->saved($request, 'cv', 'CV berhasil dihapus.');
    }

    private function replaceCv(User $user, ?string $path): ?string
    {
        return DB::transaction(function () use ($user, $path) {
            User::query()->lockForUpdate()->findOrFail($user->id);
            $detail = JobSeekerProfileDetail::firstOrCreate(['user_id' => $user->id]);
            $oldPath = $detail->cv_path;
            $detail->update(['cv_path' => $path]);

            return $oldPath;
        });
    }

    private function sectionUrl(Request $request, string $section): string
    {
        if ($request->input('profile_origin') === 'home') {
            return JobSeekerProfileView::homeUrl();
        }

        return route('dashboard.job_seeker').'#profile-'.$section;
    }

    private function saved(Request $request, string $section, string $message): RedirectResponse
    {
        return redirect($this->sectionUrl($request, $section))
            ->with('profile_detail_status.'.$section, $message);
    }
}
