<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminLoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_sign_in_view_queue_and_sign_out(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'password' => 'Rahasia123!']);
        $this->get(route('admin.login'))->assertOk()->assertSee('Masuk admin');
        $this->post(route('admin.login.store'), ['email' => $admin->email, 'password' => 'Rahasia123!'])
            ->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin);
        $this->get(route('admin.login'))->assertRedirect(route('admin.dashboard'));
        $this->get(route('admin.vacancies.queue'))->assertOk()->assertSee('Antrean pengajuan lowongan');
        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();
        $this->get(route('admin.vacancies.queue'))->assertRedirect(route('login'));
    }

    public function test_employer_can_switch_to_admin_login_without_being_logged_out_on_page_load(): void
    {
        $employer = User::factory()->employer()->create();
        $this->actingAs($employer)->get(route('admin.login'))->assertOk()
            ->assertSeeText('Anda masih masuk dengan akun Pemberi Kerja.')
            ->assertSeeText('Keluar dan masuk sebagai admin')
            ->assertDontSee('name="password"', false);
        $this->assertAuthenticatedAs($employer);
        $this->get(route('admin.dashboard'))->assertForbidden();

        $this->post(route('logout'), ['return_to' => 'admin-login'])->assertRedirect(route('admin.login'));
        $this->assertGuest();
        $this->get(route('admin.login'))->assertOk()->assertSee('name="password"', false);
    }

    public function test_wrong_password_and_non_admin_accounts_are_rejected(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'password' => 'Rahasia123!']);
        $employer = User::factory()->create(['role' => User::ROLE_EMPLOYER, 'password' => 'Rahasia123!']);

        foreach ([[$admin->email, 'salah'], [$employer->email, 'Rahasia123!']] as [$email, $password]) {
            $this->from(route('admin.login'))->post(route('admin.login.store'), compact('email', 'password'))
                ->assertRedirect(route('admin.login'))->assertSessionHasErrors(['email' => 'Email atau kata sandi tidak sesuai.']);
            $this->assertGuest();
        }
    }
}
