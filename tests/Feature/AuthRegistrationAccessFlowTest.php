<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * SKM-41: Pengujian end-to-end alur registrasi, login/logout,
 * penetapan peran, dan pembatasan akses halaman berbasis peran.
 */
class AuthRegistrationAccessFlowTest extends TestCase
{
    use RefreshDatabase;

    // =========================================================================
    // 1. Registrasi Publik & Ketiadaan Opsi Peran Admin
    // =========================================================================

    public function test_public_pages_and_forms_do_not_offer_admin_role(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Pencari Kerja')
            ->assertSee('Pemberi Kerja / Perusahaan')
            ->assertDontSee('Daftar sebagai Admin')
            ->assertDontSee('value="admin"', false);

        $this->get(route('jobseeker.register'))
            ->assertOk()
            ->assertSee('Daftar sebagai Pencari Kerja')
            ->assertDontSee('name="role"', false)
            ->assertDontSee('value="admin"', false);

        $this->get(route('employer.register'))
            ->assertOk()
            ->assertSee('Daftar sebagai Perusahaan')
            ->assertDontSee('name="role"', false)
            ->assertDontSee('value="admin"', false);

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Pencari kerja')
            ->assertSee('Pemberi kerja')
            ->assertDontSee('>Admin</span>', false)
            ->assertDontSee('value="admin"', false);

        $this->get(route('login', ['role' => 'admin']))
            ->assertOk()
            ->assertSee('Pilih jenis akun untuk melanjutkan ke MitraKerja.')
            ->assertDontSee('name="password"', false);
    }

    #[DataProvider('adminRolePayloads')]
    public function test_public_registration_endpoints_reject_admin_role_attempts(string $adminRole): void
    {
        $payload = [
            'name' => 'Penguji Admin',
            'password' => 'Rahasia123!',
            'password_confirmation' => 'Rahasia123!',
            'role' => $adminRole,
        ];

        $this->from(route('jobseeker.register'))
            ->post(route('jobseeker.register.store'), $payload + ['email' => 'js.admin@example.test'])
            ->assertRedirect(route('jobseeker.register'))
            ->assertSessionHasErrors('role');

        $this->from(route('employer.register'))
            ->post(route('employer.register.store'), $payload + ['email' => 'emp.admin@example.test'])
            ->assertRedirect(route('employer.register'))
            ->assertSessionHasErrors('role');

        $this->post(route('register.store'), $payload + ['email' => 'daftar.admin@example.test'])
            ->assertSessionHasErrors('role');

        $this->post(route('register'), $payload + ['email' => 'register.admin@example.test'])
            ->assertSessionHasErrors('role');

        $this->post(route('users.store'), $payload + ['email' => 'users.admin@example.test'])
            ->assertSessionHasErrors('role');

        $this->assertDatabaseCount('users', 0);
    }

    public static function adminRolePayloads(): array
    {
        return [
            'lowercase admin' => ['admin'],
            'titlecase Admin' => ['Admin'],
            'uppercase ADMIN' => ['ADMIN'],
            'administrator' => ['administrator'],
            'superadmin' => ['superadmin'],
        ];
    }

    #[DataProvider('invalidRegistrationInputs')]
    public function test_job_seeker_and_company_registration_reject_invalid_inputs(array $overrides, array $expectedErrors): void
    {
        $basePayload = [
            'name' => 'Pengguna Valid',
            'email' => 'pengguna.valid@example.test',
            'password' => 'Rahasia123!',
            'password_confirmation' => 'Rahasia123!',
        ];

        $payload = array_replace($basePayload, $overrides);

        $this->from(route('jobseeker.register'))
            ->post(route('jobseeker.register.store'), $payload)
            ->assertRedirect(route('jobseeker.register'))
            ->assertSessionHasErrors($expectedErrors);

        $this->from(route('employer.register'))
            ->post(route('employer.register.store'), $payload)
            ->assertRedirect(route('employer.register'))
            ->assertSessionHasErrors($expectedErrors);

        $this->assertDatabaseCount('users', 0);
    }

    public static function invalidRegistrationInputs(): array
    {
        return [
            'empty required fields' => [
                ['name' => '', 'email' => '', 'password' => '', 'password_confirmation' => ''],
                ['name', 'email', 'password'],
            ],
            'whitespace only name' => [
                ['name' => '   '],
                ['name'],
            ],
            'invalid email format' => [
                ['email' => 'bukan-email-valid'],
                ['email'],
            ],
            'password under 8 chars' => [
                ['password' => '1234567', 'password_confirmation' => '1234567'],
                ['password'],
            ],
            'password confirmation mismatch' => [
                ['password_confirmation' => 'Berbeda123!'],
                ['password'],
            ],
            'name exceeds 255 chars' => [
                ['name' => str_repeat('a', 256)],
                ['name'],
            ],
        ];
    }

    public function test_duplicate_email_is_rejected_on_both_registration_forms(): void
    {
        User::factory()->jobSeeker()->create(['email' => 'duplikat@example.test']);

        $payload = [
            'name' => 'Akun Duplikat',
            'email' => 'duplikat@example.test',
            'password' => 'Rahasia123!',
            'password_confirmation' => 'Rahasia123!',
        ];

        $this->from(route('jobseeker.register'))
            ->post(route('jobseeker.register.store'), $payload)
            ->assertRedirect(route('jobseeker.register'))
            ->assertSessionHasErrors('email');

        $this->from(route('employer.register'))
            ->post(route('employer.register.store'), $payload)
            ->assertRedirect(route('employer.register'))
            ->assertSessionHasErrors('email');

        $this->assertDatabaseCount('users', 1);
    }

    // =========================================================================
    // 2. Alur End-to-End: Registrasi -> Login -> Akses -> Logout -> Re-akses
    // =========================================================================

    public function test_job_seeker_full_auth_lifecycle_register_login_access_logout_reaccess(): void
    {
        $email = 'pencari.e2e@example.test';
        $password = 'Rahasia123!';

        // 1. Registrasi pencari kerja
        $this->from(route('jobseeker.register'))
            ->post(route('jobseeker.register.store'), [
                'name' => 'Andi Pencari Kerja',
                'email' => $email,
                'password' => $password,
                'password_confirmation' => $password,
            ])
            ->assertRedirect(route('jobseeker.register'))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status');

        $this->assertGuest();

        $user = User::query()->where('email', $email)->firstOrFail();
        $this->assertSame(UserRole::JOB_SEEKER->value, $user->role);
        $this->assertTrue(Hash::check($password, $user->password));

        // 2. Login sebagai pencari kerja
        $this->post(route('login.store'), [
            'role' => UserRole::JOB_SEEKER->value,
            'email' => $email,
            'password' => $password,
        ])->assertRedirect(route('dashboard.job_seeker'));

        $this->assertAuthenticatedAs($user);

        // 3. Akses halaman sesuai peran dan tolak halaman peran lain
        $this->get(route('dashboard.job_seeker'))->assertOk();
        $this->get(route('lowongan.index'))->assertOk();
        $this->get(route('profile.show'))->assertOk()->assertJsonPath('role', 'job_seeker');
        $this->get(route('dashboard.employer'))->assertForbidden();
        $this->get(route('kelola-lowongan.index'))->assertForbidden();

        // 4. Logout
        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();

        // 5. Akses ulang halaman terbatas setelah logout harus ditolak
        foreach ($this->protectedRoutes() as $url) {
            $this->get($url)->assertRedirect(route('login'));
        }
    }

    public function test_employer_full_auth_lifecycle_register_login_access_logout_reaccess(): void
    {
        $email = 'hrd.e2e@example.test';
        $password = 'Rahasia123!';

        // 1. Registrasi perusahaan
        $this->from(route('employer.register'))
            ->post(route('employer.register.store'), [
                'name' => 'PT Mitra Karya E2E',
                'email' => $email,
                'password' => $password,
                'password_confirmation' => $password,
            ])
            ->assertRedirect(route('employer.register'))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status');

        $this->assertGuest();

        $user = User::query()->where('email', $email)->firstOrFail();
        $this->assertSame(UserRole::EMPLOYER->value, $user->role);
        $this->assertTrue(Hash::check($password, $user->password));

        // 2. Login sebagai perusahaan
        $loginResponse = $this->post(route('login.store'), [
            'role' => UserRole::EMPLOYER->value,
            'email' => $email,
            'password' => $password,
        ]);

        $loginResponse->assertRedirect(route('dashboard.employer'));
        $this->assertAuthenticatedAs($user);

        // 3. Halaman /akun memuat tautan ke Dashboard Perusahaan & akses halaman sesuai peran
        $this->get(route('account'))
            ->assertOk()
            ->assertSee('Buka Dashboard Perusahaan')
            ->assertSee(route('dashboard.employer'), false);

        $this->get(route('dashboard.employer'))->assertOk();
        $this->get(route('kelola-lowongan.index'))->assertOk();
        $this->get(route('profile.show'))->assertOk()->assertJsonPath('role', 'employer');
        $this->get(route('dashboard.job_seeker'))->assertForbidden();
        $this->get(route('lowongan.index'))->assertForbidden();

        // 4. Logout
        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();

        // 5. Akses ulang halaman terbatas setelah logout harus ditolak
        foreach ($this->protectedRoutes() as $url) {
            $this->get($url)->assertRedirect(route('login'));
        }
    }

    // =========================================================================
    // 3. Skenario Gagal Login & Pembatasan Peran Saat Login
    // =========================================================================

    public function test_login_fails_for_invalid_credentials_for_both_roles(): void
    {
        $jobSeeker = User::factory()->jobSeeker()->create(['password' => 'Rahasia123!']);
        $employer = User::factory()->employer()->create(['password' => 'Rahasia123!']);

        // Salah password untuk pencari kerja
        $this->from(route('login', ['role' => 'job_seeker']))
            ->post(route('login.store'), [
                'role' => 'job_seeker',
                'email' => $jobSeeker->email,
                'password' => 'SalahPassword!',
            ])
            ->assertRedirect(route('login', ['role' => 'job_seeker']))
            ->assertSessionHasErrors(['email' => 'Email atau kata sandi tidak sesuai.']);
        $this->assertGuest();

        // Salah password untuk perusahaan
        $this->from(route('login', ['role' => 'employer']))
            ->post(route('login.store'), [
                'role' => 'employer',
                'email' => $employer->email,
                'password' => 'SalahPassword!',
            ])
            ->assertRedirect(route('login', ['role' => 'employer']))
            ->assertSessionHasErrors(['email' => 'Email atau kata sandi tidak sesuai.']);
        $this->assertGuest();

        // Input login kosong atau format email tidak valid
        $this->from(route('login', ['role' => 'job_seeker']))
            ->post(route('login.store'), [
                'role' => 'job_seeker',
                'email' => '',
                'password' => '',
            ])
            ->assertRedirect(route('login', ['role' => 'job_seeker']))
            ->assertSessionHasErrors(['email', 'password']);
        $this->assertGuest();
    }

    public function test_login_rejects_cross_role_and_admin_role_attempts(): void
    {
        $jobSeeker = User::factory()->jobSeeker()->create(['password' => 'Rahasia123!']);
        $employer = User::factory()->employer()->create(['password' => 'Rahasia123!']);
        $internalAdmin = User::factory()->create([
            'role' => 'admin',
            'password' => 'Rahasia123!',
        ]);

        // Lintas peran: pencari kerja login lewat form employer
        $this->from(route('login', ['role' => 'employer']))
            ->post(route('login.store'), [
                'role' => 'employer',
                'email' => $jobSeeker->email,
                'password' => 'Rahasia123!',
            ])
            ->assertRedirect(route('login', ['role' => 'employer']))
            ->assertSessionHasErrors(['email' => 'Email atau kata sandi tidak sesuai.']);
        $this->assertGuest();

        // Lintas peran: perusahaan login lewat form pencari kerja
        $this->from(route('login', ['role' => 'job_seeker']))
            ->post(route('login.store'), [
                'role' => 'job_seeker',
                'email' => $employer->email,
                'password' => 'Rahasia123!',
            ])
            ->assertRedirect(route('login', ['role' => 'job_seeker']))
            ->assertSessionHasErrors(['email' => 'Email atau kata sandi tidak sesuai.']);
        $this->assertGuest();

        // Login sebagai role admin ditolak oleh validasi publik
        $this->from(route('login'))
            ->post(route('login.store'), [
                'role' => 'admin',
                'email' => $internalAdmin->email,
                'password' => 'Rahasia123!',
            ])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('role');
        $this->assertGuest();
    }

    public function test_guest_logout_is_rejected_and_get_logout_is_method_not_allowed(): void
    {
        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->get('/keluar')->assertStatus(405);
    }

    // =========================================================================
    // 4. Matriks Pembatasan Akses Halaman Terbatas (Tanpa Pengujian Profil Rinci)
    // =========================================================================

    public function test_access_control_matrix_for_guest_job_seeker_employer_and_non_supported_role(): void
    {
        $jobSeeker = User::factory()->jobSeeker()->create();
        $employer = User::factory()->employer()->create();
        $internalAdmin = User::factory()->create(['role' => 'admin']);

        $jobSeekerOnlyRoutes = [
            route('dashboard.job_seeker'),
            route('jobseeker.profile.edit'),
            route('jobseeker.jaringan'),
            route('jobseeker.pesan'),
            route('jobseeker.notifikasi'),
            route('lowongan.index'),
        ];

        $employerOnlyRoutes = [
            route('dashboard.employer'),
            route('employer.profile.edit'),
            route('kelola-lowongan.index'),
        ];

        // Guest ditolak di semua route terbatas (web redirect ke /masuk, JSON 401)
        foreach (array_merge([route('account'), route('profile.show')], $jobSeekerOnlyRoutes, $employerOnlyRoutes) as $url) {
            $this->get($url)->assertRedirect(route('login'));
            $this->getJson($url)->assertStatus(401);
        }
        $this->patch(route('jobseeker.profile.update'), [])->assertRedirect(route('login'));
        $this->patch(route('employer.profile.update'), [])->assertRedirect(route('login'));

        // Pencari kerja diizinkan di route pencari kerja, ditolak (403) di route perusahaan
        $this->actingAs($jobSeeker);
        foreach ($jobSeekerOnlyRoutes as $url) {
            $this->followingRedirects()->get($url)->assertOk();
        }
        foreach ($employerOnlyRoutes as $url) {
            $this->get($url)->assertForbidden();
        }
        $this->patch(route('employer.profile.update'), [])->assertForbidden();

        // Perusahaan diizinkan di route perusahaan, ditolak (403) di route pencari kerja
        $this->actingAs($employer);
        foreach ($employerOnlyRoutes as $url) {
            $this->get($url)->assertOk();
        }
        foreach ($jobSeekerOnlyRoutes as $url) {
            $this->get($url)->assertForbidden();
        }
        $this->patch(route('jobseeker.profile.update'), [])->assertForbidden();

        // Role selain job_seeker / employer (mis. admin internal) ditolak (403) pada kedua area
        $this->actingAs($internalAdmin);
        foreach (array_merge($jobSeekerOnlyRoutes, $employerOnlyRoutes) as $url) {
            $this->get($url)->assertForbidden();
        }
    }

    /**
     * @return list<string>
     */
    private function protectedRoutes(): array
    {
        return [
            route('account'),
            route('profile.show'),
            route('dashboard.job_seeker'),
            route('jobseeker.profile.edit'),
            route('jobseeker.jaringan'),
            route('jobseeker.pesan'),
            route('jobseeker.notifikasi'),
            route('lowongan.index'),
            route('dashboard.employer'),
            route('employer.profile.edit'),
            route('kelola-lowongan.index'),
        ];
    }
}
