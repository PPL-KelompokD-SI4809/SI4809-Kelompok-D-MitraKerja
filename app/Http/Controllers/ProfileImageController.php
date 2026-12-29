<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\JobSeekerProfileView;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class ProfileImageController extends Controller
{
    private const IMAGE_RULES = ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:max_width=4096,max_height=4096'];

    public function show(Request $request): StreamedResponse
    {
        return $this->imageResponse($request->user()->profile_photo_path);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless(Schema::hasColumn('users', 'profile_photo_path'), 503);

        $request->validateWithBag('photo', ['photo' => self::IMAGE_RULES], [
            'photo.required' => 'Pilih foto profil terlebih dahulu.',
            'photo.image' => 'Foto harus berupa gambar.',
            'photo.mimes' => 'Gunakan foto JPG, PNG, atau WebP.',
            'photo.max' => 'Ukuran foto maksimal 2 MB.',
            'photo.dimensions' => 'Dimensi foto maksimal 4.096 × 4.096 piksel.',
        ]);

        $user = $request->user();
        $this->upload($request, 'photo', 'profile_photo_path', $user->isEmployer() ? 'employer-photos' : 'job-seeker-photos');

        if ($user->isJobSeeker() && $request->input('from') === 'home') {
            return redirect(JobSeekerProfileView::homeUrl())->with('profile_photo_status', 'Foto profil berhasil diperbarui.');
        }

        return redirect()->route($this->dashboardRoute($user))
            ->with('profile_photo_status', 'Foto profil berhasil diperbarui.');
    }

    public function showBanner(Request $request): StreamedResponse
    {
        return $this->imageResponse($request->user()->profile_banner_path);
    }

    public function storeBanner(Request $request): RedirectResponse
    {
        abort_unless(Schema::hasColumn('users', 'profile_banner_path'), 503);

        $request->validateWithBag('banner', ['banner' => self::IMAGE_RULES], [
            'banner.required' => 'Pilih gambar untuk banner terlebih dahulu.',
            'banner.image' => 'Banner harus berupa gambar.',
            'banner.mimes' => 'Gunakan banner JPG, PNG, atau WebP.',
            'banner.max' => 'Ukuran banner maksimal 2 MB.',
            'banner.dimensions' => 'Dimensi banner maksimal 4.096 × 4.096 piksel.',
        ]);

        $user = $request->user();
        $this->upload($request, 'banner', 'profile_banner_path', $user->isEmployer() ? 'employer-banners' : 'job-seeker-banners');

        return redirect()->route($this->dashboardRoute($user))->with('profile_banner_status', 'Banner profil berhasil diperbarui.');
    }

    public function deleteBanner(Request $request): RedirectResponse
    {
        abort_unless(Schema::hasColumn('users', 'profile_banner_path'), 503);

        $user = $request->user();
        $this->replaceImage($user->id, 'profile_banner_path', null);

        return redirect()->route($this->dashboardRoute($user))->with('profile_banner_status', 'Banner profil kembali ke tampilan bawaan.');
    }

    private function dashboardRoute(User $user): string
    {
        return $user->isEmployer() ? 'dashboard.employer' : 'dashboard.job_seeker';
    }

    private function imageResponse(?string $path): StreamedResponse
    {
        $disk = Storage::disk('local');

        abort_unless($path && $disk->exists($path), 404);

        return $disk->response($path, headers: [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function upload(Request $request, string $field, string $column, string $directory): void
    {
        $userId = $request->user()->id;
        $path = Storage::disk('local')->putFile($directory.'/'.$userId, $request->file($field));

        if ($path === false) {
            throw ValidationException::withMessages([$field => 'Gambar gagal disimpan. Silakan coba lagi.'])->errorBag($field);
        }

        $this->replaceImage($userId, $column, $path);
    }

    private function replaceImage(int $userId, string $column, ?string $path): void
    {
        $disk = Storage::disk('local');

        try {
            $previousPath = DB::transaction(function () use ($userId, $column, $path) {
                $user = User::query()->lockForUpdate()->findOrFail($userId);
                $previousPath = $user->{$column};
                $user->{$column} = $path;
                $user->save();

                return $previousPath;
            }, 3);
        } catch (Throwable $exception) {
            if ($path !== null) {
                $disk->delete($path);
            }
            throw $exception;
        }

        if ($previousPath) {
            $disk->delete($previousPath);
        }
    }
}
