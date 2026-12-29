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

    /**
     * @var array<string, array{column: string, directory_suffix: string, label: string, required_message: string, flash_key: string, success_message: string}>
     */
    private const IMAGE_CONFIGS = [
        'photo' => [
            'column' => 'profile_photo_path',
            'directory_suffix' => 'photos',
            'label' => 'foto',
            'required_message' => 'Pilih foto profil terlebih dahulu.',
            'flash_key' => 'profile_photo_status',
            'success_message' => 'Foto profil berhasil diperbarui.',
        ],
        'banner' => [
            'column' => 'profile_banner_path',
            'directory_suffix' => 'banners',
            'label' => 'banner',
            'required_message' => 'Pilih gambar untuk banner terlebih dahulu.',
            'flash_key' => 'profile_banner_status',
            'success_message' => 'Banner profil berhasil diperbarui.',
        ],
    ];

    public function show(Request $request): StreamedResponse
    {
        return $this->imageResponse($request->user()->profile_photo_path);
    }

    public function store(Request $request): RedirectResponse
    {
        return $this->handleStore($request, 'photo');
    }

    public function showBanner(Request $request): StreamedResponse
    {
        return $this->imageResponse($request->user()->profile_banner_path);
    }

    public function storeBanner(Request $request): RedirectResponse
    {
        return $this->handleStore($request, 'banner');
    }

    public function deleteBanner(Request $request): RedirectResponse
    {
        abort_unless(Schema::hasColumn('users', 'profile_banner_path'), 503);

        $user = $request->user();
        $this->replaceImage($user->id, 'profile_banner_path', null);

        return redirect()->route($this->dashboardRoute($user))->with('profile_banner_status', 'Banner profil kembali ke tampilan bawaan.');
    }

    private function handleStore(Request $request, string $field): RedirectResponse
    {
        $config = self::IMAGE_CONFIGS[$field];

        abort_unless(Schema::hasColumn('users', $config['column']), 503);

        $label = $config['label'];
        $upperLabel = ucfirst($label);

        $request->validateWithBag($field, [$field => self::IMAGE_RULES], [
            "{$field}.required" => $config['required_message'],
            "{$field}.image" => "{$upperLabel} harus berupa gambar.",
            "{$field}.mimes" => "Gunakan {$label} JPG, PNG, atau WebP.",
            "{$field}.max" => "Ukuran {$label} maksimal 2 MB.",
            "{$field}.dimensions" => "Dimensi {$label} maksimal 4.096 × 4.096 piksel.",
        ]);

        $user = $request->user();
        $this->upload($request, $field);

        if ($field === 'photo' && $user->isJobSeeker() && $request->input('from') === 'home') {
            return redirect(JobSeekerProfileView::homeUrl())->with($config['flash_key'], $config['success_message']);
        }

        return redirect()->route($this->dashboardRoute($user))
            ->with($config['flash_key'], $config['success_message']);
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

    private function upload(Request $request, string $field): void
    {
        $config = self::IMAGE_CONFIGS[$field];
        $user = $request->user();
        $prefix = $user->isEmployer() ? 'employer' : 'job-seeker';
        $directory = "{$prefix}-{$config['directory_suffix']}/{$user->id}";
        $path = Storage::disk('local')->putFile($directory, $request->file($field));

        if ($path === false) {
            throw ValidationException::withMessages([$field => 'Gambar gagal disimpan. Silakan coba lagi.'])->errorBag($field);
        }

        $this->replaceImage($user->id, $config['column'], $path);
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
