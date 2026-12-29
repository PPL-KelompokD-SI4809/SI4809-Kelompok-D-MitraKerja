<?php

use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\AdminSessionController;
use App\Http\Controllers\AdminVacancyDecisionController;
use App\Http\Controllers\AdminVacancyQueueController;
use App\Http\Controllers\AuthenticatedSessionController;
use App\Http\Controllers\CompanyProfileController;
use App\Http\Controllers\CompanyRegistrationController;
use App\Http\Controllers\EmployerVacancyController;
use App\Http\Controllers\IndonesianRegionController;
use App\Http\Controllers\JobApplicationController;
use App\Http\Controllers\CareerAiMatchController;
use App\Http\Controllers\NotificationInboxController;
use App\Http\Controllers\JobSeekerApplicationController;
use App\Http\Controllers\JobSeekerProfileDetailController;
use App\Http\Controllers\JobSeekerRegistrationController;
use App\Http\Controllers\JobVacancyDraftController;
use App\Http\Controllers\PasswordRecoveryController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProfileImageController;
use App\Http\Controllers\RegistrationController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VacancySearchController;
use App\Http\Requests\FilterVacanciesRequest;
use App\Models\JobVacancy;
use App\Support\JobSeekerProfileView;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

// ============================================================
// Route Publik (tanpa login)
// ============================================================

Route::get('/', function () {
    $publishedVacancies = collect();

    try {
        if (Schema::hasTable('job_vacancies')) {
            $publishedVacancies = JobVacancy::published()
                ->with('employer.companyProfile')
                ->latest('published_at')
                ->latest('id')
                ->take(6)
                ->get();
        }
    } catch (QueryException) {
        $publishedVacancies = collect();
    }

    $user = auth()->user();
    $profile = $user?->isJobSeeker() ? JobSeekerProfileView::data($user) : [];

    return view('home', ['publishedVacancies' => $publishedVacancies] + $profile);
})->name('home');

Route::get('/cari-lowongan', [VacancySearchController::class, 'index'])->name('vacancies.search');
Route::get('/cari-lowongan/{vacancy}', [VacancySearchController::class, 'show'])
    ->whereNumber('vacancy')
    ->name('vacancies.show');

Route::get('/masuk', [AuthenticatedSessionController::class, 'create'])->name('login');

Route::post('/masuk', [AuthenticatedSessionController::class, 'store'])
    ->middleware(['guest', 'throttle:5,1'])->name('login.store');

Route::middleware('guest')->group(function () {
    Route::view('/lupa-kata-sandi', 'auth.forgot-password')->name('password.request');
    Route::post('/lupa-kata-sandi', [PasswordRecoveryController::class, 'send'])
        ->middleware('throttle:5,1,password-recovery-request:')->name('password.email');
    Route::get('/atur-ulang-kata-sandi/{token}', [PasswordRecoveryController::class, 'edit'])
        ->middleware('throttle:20,1,password-recovery-link:')->name('password.reset');
    Route::post('/atur-ulang-kata-sandi/{token}', [PasswordRecoveryController::class, 'update'])
        ->middleware('throttle:5,1,password-recovery-update:')->name('password.update');
});

Route::get('/admin/masuk', [AdminSessionController::class, 'create'])->name('admin.login');
Route::post('/admin/masuk', [AdminSessionController::class, 'store'])
    ->middleware(['guest', 'throttle:5,1'])->name('admin.login.store');
Route::view('/akun', 'auth.account')->middleware('auth')->name('account');
Route::post('/keluar', [AuthenticatedSessionController::class, 'destroy'])
    ->middleware('auth')->name('logout');

// Pencari Kerja Registration Routes
Route::get('/daftar/pencari-kerja', [JobSeekerRegistrationController::class, 'create'])
    ->name('jobseeker.register');

Route::post('/daftar/pencari-kerja', [JobSeekerRegistrationController::class, 'store'])
    ->name('jobseeker.register.store');

// Perusahaan / Employer Registration Routes
Route::get('/daftar/perusahaan', [CompanyRegistrationController::class, 'create'])
    ->name('employer.register');

Route::post('/daftar/perusahaan', [CompanyRegistrationController::class, 'store'])
    ->name('employer.register.store');

// Unified Public Registration Endpoint
Route::post('/daftar', [RegistrationController::class, 'store'])
    ->name('register.store');

Route::post('/register', [RegistrationController::class, 'store'])
    ->name('register');

// Backend User Account Storage Endpoint (SKM-45)
Route::post('/users', [UserController::class, 'store'])
    ->name('users.store');

// ============================================================
// Route yang Memerlukan Login (auth)
// SKM-39
// ============================================================

Route::middleware(['auth'])->group(function () {

    Route::middleware(['role:admin'])->group(function () {
        Route::get('/dashboard/admin', [AdminDashboardController::class, 'index'])->name('admin.dashboard');
        Route::get('/dashboard/admin/antrean-lowongan', [AdminVacancyQueueController::class, 'index'])
            ->name('admin.vacancies.queue');
        Route::get('/dashboard/admin/daftar-pengajuan', [AdminVacancyQueueController::class, 'submissions'])
            ->name('admin.vacancies.submissions');
        Route::get('/dashboard/admin/antrean-lowongan/{id}', [AdminVacancyQueueController::class, 'show'])
            ->whereNumber('id')
            ->name('admin.vacancies.show');
        Route::post('/dashboard/admin/antrean-lowongan/{id}/setujui', [AdminVacancyQueueController::class, 'approve'])
            ->whereNumber('id')
            ->name('admin.vacancies.approve');
        Route::patch('/dashboard/admin/antrean-lowongan/{id}/keputusan', [AdminVacancyQueueController::class, 'decide'])
            ->whereNumber('id')
            ->name('admin.vacancies.decide');
        Route::post('/dashboard/admin/antrean-lowongan/{id}/keputusan', [AdminVacancyDecisionController::class, 'store'])
            ->whereNumber('id')
            ->name('admin.vacancies.decisions.store');
        Route::get('/dashboard/admin/antrean-lowongan/{id}/riwayat', [AdminVacancyDecisionController::class, 'history'])
            ->whereNumber('id')
            ->name('admin.vacancies.history');
    });

    // Profile routes
    Route::get('/profil', [ProfileController::class, 'show'])->name('profile.show');
    Route::get('/profile', [ProfileController::class, 'show']);
    Route::match(['put', 'patch'], '/profil', [ProfileController::class, 'update'])->name('profile.update');
    Route::match(['put', 'patch'], '/profile', [ProfileController::class, 'update']);

    // Application detail route (accessible only to owning job seeker, owning employer, or admin)
    Route::get('/lamaran/{application}', [JobApplicationController::class, 'show'])
        ->whereNumber('application')
        ->name('applications.show');

    Route::middleware(['role:job_seeker,employer'])->prefix('notifikasi')->group(function () {
        Route::get('/jumlah', [NotificationInboxController::class, 'count'])->name('notifications.count');
        Route::patch('/baca-semua', [NotificationInboxController::class, 'readAll'])->name('notifications.read-all');
        Route::post('/{notification}/buka', [NotificationInboxController::class, 'open'])
            ->whereUuid('notification')->name('notifications.open');
    });

    // ============================================================
    // Route Khusus Pencari Kerja
    // ============================================================

    Route::middleware(['role:job_seeker'])->group(function () {
        Route::get('/dashboard/pencari-kerja', [ProfileController::class, 'dashboardJobSeeker'])
            ->name('dashboard.job_seeker');
        Route::post('/dashboard/pencari-kerja/pencocokan-ai', CareerAiMatchController::class)
            ->middleware('throttle:4,1')->name('jobseeker.career-match');

        Route::get('/dashboard/pencari-kerja/lamaran', [JobSeekerApplicationController::class, 'index'])
            ->name('jobseeker.applications.status.index');
        Route::get('/dashboard/pencari-kerja/lamaran/{id}', [JobSeekerApplicationController::class, 'show'])
            ->whereNumber('id')
            ->name('jobseeker.applications.status.show');

        foreach ([
            'jaringan' => ['Jaringan Saya', 'Fitur koneksi antar pengguna belum tersedia.'],
            'pesan' => ['Pesan', 'Fitur percakapan dengan perekrut belum tersedia.'],
        ] as $slug => [$title, $description]) {
            Route::view('/dashboard/pencari-kerja/'.$slug, 'dashboard.nav-section', compact('title', 'description'))
                ->name('jobseeker.'.$slug);
        }

        Route::get('/dashboard/pencari-kerja/notifikasi', [NotificationInboxController::class, 'index'])
            ->name('jobseeker.notifikasi');

        Route::get('/dashboard/pencari-kerja/profil', [ProfileController::class, 'editJobSeeker'])
            ->name('jobseeker.profile.edit');
        Route::patch('/dashboard/pencari-kerja/profil', [ProfileController::class, 'updateJobSeeker'])
            ->name('jobseeker.profile.update');
        Route::get('/dashboard/pencari-kerja/profil/wilayah/{parent?}', IndonesianRegionController::class)
            ->where('parent', '[0-9]{2}(?:\.[0-9]{2})?')->name('jobseeker.profile.regions');
        Route::patch('/dashboard/pencari-kerja/profil/tentang', [JobSeekerProfileDetailController::class, 'updateAbout'])
            ->name('jobseeker.profile.about');
        Route::patch('/dashboard/pencari-kerja/profil/kontak', [JobSeekerProfileDetailController::class, 'updateContact'])
            ->name('jobseeker.profile.contact');
        Route::patch('/dashboard/pencari-kerja/profil/preferensi', [JobSeekerProfileDetailController::class, 'updatePreferences'])
            ->name('jobseeker.profile.preferences');
        Route::get('/dashboard/pencari-kerja/profil/foto', [ProfileImageController::class, 'show'])
            ->name('jobseeker.profile.photo.show');
        Route::post('/dashboard/pencari-kerja/profil/foto', [ProfileImageController::class, 'store'])
            ->name('jobseeker.profile.photo.store');
        Route::get('/dashboard/pencari-kerja/profil/banner', [ProfileImageController::class, 'showBanner'])
            ->name('jobseeker.profile.banner.show');
        Route::post('/dashboard/pencari-kerja/profil/banner', [ProfileImageController::class, 'storeBanner'])
            ->name('jobseeker.profile.banner.store');
        Route::delete('/dashboard/pencari-kerja/profil/banner', [ProfileImageController::class, 'deleteBanner'])
            ->name('jobseeker.profile.banner.delete');
        Route::patch('/dashboard/pencari-kerja/profil/bagian/{section}', [JobSeekerProfileDetailController::class, 'update'])
            ->whereIn('section', array_keys(JobSeekerProfileDetailController::SECTIONS))->name('jobseeker.profile.section');
        Route::post('/dashboard/pencari-kerja/profil/cv', [JobSeekerProfileDetailController::class, 'uploadCv'])
            ->name('jobseeker.profile.cv.upload');
        Route::get('/dashboard/pencari-kerja/profil/cv', [JobSeekerProfileDetailController::class, 'downloadCv'])
            ->name('jobseeker.profile.cv.download');
        Route::get('/dashboard/pencari-kerja/profil/cv/lihat', [JobSeekerProfileDetailController::class, 'previewCv'])
            ->name('jobseeker.profile.cv.preview');
        Route::delete('/dashboard/pencari-kerja/profil/cv', [JobSeekerProfileDetailController::class, 'deleteCv'])
            ->name('jobseeker.profile.cv.delete');

        Route::get('/lowongan', function (FilterVacanciesRequest $request) {
            $filters = $request->validated();
            $activeVacancies = JobVacancy::active()
                ->filtered($filters)
                ->with('employer.companyProfile')
                ->latest('id')
                ->get();
            $publishedVacancies = JobVacancy::published()
                ->filtered($filters)
                ->with('employer.companyProfile')
                ->latest('published_at')
                ->latest('id')
                ->get();

            return response()->json([
                'message' => 'Daftar lowongan untuk pencari kerja',
                'data' => $activeVacancies,
                'vacancies' => $publishedVacancies,
            ]);
        })->name('lowongan.index');

        Route::get('/lamaran', [JobApplicationController::class, 'jobSeekerIndex'])
            ->name('jobseeker.applications.index');
        Route::post('/lamaran', [JobApplicationController::class, 'store'])
            ->name('jobseeker.applications.store');
        Route::post('/lowongan/{vacancy}/lamar', [JobApplicationController::class, 'store'])
            ->whereNumber('vacancy')
            ->name('jobseeker.vacancies.apply');
    });

    // ============================================================
    // Route Khusus Perusahaan
    // ============================================================

    Route::middleware(['role:employer'])->group(function () {
        Route::get('/dashboard/perusahaan/draft-lowongan', [JobVacancyDraftController::class, 'pageIndex'])->name('employer.drafts.index');
        Route::get('/dashboard/perusahaan/draft-lowongan/buat', [JobVacancyDraftController::class, 'create'])->name('employer.drafts.create');
        Route::post('/dashboard/perusahaan/draft-lowongan', [JobVacancyDraftController::class, 'storePage'])->name('employer.drafts.store');
        Route::get('/dashboard/perusahaan/draft-lowongan/{id}/edit', [JobVacancyDraftController::class, 'edit'])->whereNumber('id')->name('employer.drafts.edit');
        Route::patch('/dashboard/perusahaan/draft-lowongan/{id}', [JobVacancyDraftController::class, 'updatePage'])->whereNumber('id')->name('employer.drafts.update');
        Route::delete('/dashboard/perusahaan/draft-lowongan/{id}', [JobVacancyDraftController::class, 'destroyPage'])->whereNumber('id')->name('employer.drafts.destroy');
        Route::get('/lowongan/draft', [JobVacancyDraftController::class, 'index'])->name('vacancy.drafts.index');
        Route::post('/lowongan/draft', [JobVacancyDraftController::class, 'store'])->name('vacancy.drafts.store');
        Route::get('/lowongan/draft/{id}', [JobVacancyDraftController::class, 'show'])->whereNumber('id')->name('vacancy.drafts.show');
        Route::patch('/lowongan/draft/{id}', [JobVacancyDraftController::class, 'update'])->whereNumber('id')->name('vacancy.drafts.update');

        Route::get('/dashboard/perusahaan', [EmployerVacancyController::class, 'dashboard'])
            ->name('dashboard.employer');
        Route::get('/dashboard/perusahaan/notifikasi', [NotificationInboxController::class, 'index'])
            ->name('employer.notifications');

        Route::get('/dashboard/perusahaan/profil', [CompanyProfileController::class, 'edit'])
            ->name('employer.profile.edit');
        Route::patch('/dashboard/perusahaan/profil', [CompanyProfileController::class, 'update'])
            ->name('employer.profile.update');
        Route::patch('/dashboard/perusahaan/profil/kontak', [CompanyProfileController::class, 'updateContact'])
            ->name('employer.profile.contact');
        Route::get('/dashboard/perusahaan/profil/foto', [ProfileImageController::class, 'show'])
            ->name('employer.profile.photo.show');
        Route::post('/dashboard/perusahaan/profil/foto', [ProfileImageController::class, 'store'])
            ->name('employer.profile.photo.store');
        Route::get('/dashboard/perusahaan/profil/banner', [ProfileImageController::class, 'showBanner'])
            ->name('employer.profile.banner.show');
        Route::post('/dashboard/perusahaan/profil/banner', [ProfileImageController::class, 'storeBanner'])
            ->name('employer.profile.banner.store');
        Route::delete('/dashboard/perusahaan/profil/banner', [ProfileImageController::class, 'deleteBanner'])
            ->name('employer.profile.banner.delete');

        Route::get('/kelola-lowongan', [EmployerVacancyController::class, 'index'])
            ->name('kelola-lowongan.index');
        Route::get('/kelola-lowongan/{id}', [EmployerVacancyController::class, 'show'])
            ->whereNumber('id')->name('kelola-lowongan.show');
        Route::get('/kelola-lowongan/{id}/riwayat', [EmployerVacancyController::class, 'history'])
            ->whereNumber('id')->name('kelola-lowongan.history');
        Route::post('/kelola-lowongan/{id}/ajukan', [JobVacancyDraftController::class, 'submit'])
            ->whereNumber('id')->name('kelola-lowongan.submit');
        Route::get('/kelola-lowongan/{vacancy}/kandidat', [JobApplicationController::class, 'employerVacancyApplications'])
            ->whereNumber('vacancy')
            ->name('employer.vacancies.applications');
        Route::get('/kelola-lowongan/{vacancy}/kandidat/{application}/cv', [JobApplicationController::class, 'previewCandidateCv'])
            ->whereNumber(['vacancy', 'application'])
            ->name('employer.vacancies.applications.cv');
        Route::patch('/kelola-lowongan/{vacancy}/kandidat/{application}/status', [JobApplicationController::class, 'updateStatus'])
            ->whereNumber('vacancy')
            ->whereNumber('application')
            ->name('employer.vacancies.applications.update-status');
    });
});
