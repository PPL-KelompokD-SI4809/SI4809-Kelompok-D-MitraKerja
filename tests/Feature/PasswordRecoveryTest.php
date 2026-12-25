<?php

namespace Tests\Feature;

use App\Jobs\SendPasswordRecoveryLink;
use App\Models\User;
use App\Notifications\PasswordRecoveryLink;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PasswordRecoveryTest extends TestCase
{
    use RefreshDatabase;

    private const OLD_PASSWORD = 'Awal-Mitra-2026';

    private const NEW_PASSWORD = 'Baru-Mitra-2026';

    protected function setUp(): void
    {
        parent::setUp();
        config(['queue.default' => 'sync', 'mail.default' => 'array']);
    }

    public static function recoverableRoles(): array
    {
        return [
            'pencari kerja' => ['job_seeker', 'dashboard.job_seeker'],
            'pemberi kerja' => ['employer', 'dashboard.employer'],
        ];
    }

    #[DataProvider('recoverableRoles')]
    public function test_user_can_reset_password_from_email_then_sign_in(string $role, string $dashboard): void
    {
        Notification::fake();
        $user = User::factory()->create([
            'role' => $role,
            'password' => self::OLD_PASSWORD,
            'remember_token' => 'old-remember-token',
        ]);

        $this->get(route('login', ['role' => $role]))
            ->assertOk()->assertSee(route('password.request'), false)->assertSeeText('Lupa kata sandi?');
        $this->get(route('password.request'))->assertOk()->assertSeeText('Kirim tautan pemulihan');
        $this->post(route('password.email'), ['email' => $user->email])->assertRedirect(route('password.request'));
        Notification::assertSentTo($user, PasswordRecoveryLink::class);
        $notification = Notification::sent($user, PasswordRecoveryLink::class)->sole();
        $link = $notification->toMail($user)->actionUrl;
        $this->assertSame(route('password.reset', ['token' => $notification->token, 'email' => $user->email]), $link);
        $this->get($link)->assertOk()->assertHeader('Referrer-Policy', 'no-referrer')->assertSeeText('Simpan kata sandi baru');

        $reset = route('password.update', ['token' => $notification->token]);
        $this->post($reset, $this->payload($user))
            ->assertRedirect(route('login'))->assertSessionHas('password_reset_status');
        $this->get(route('login'))->assertOk()->assertSeeText('Kata sandi berhasil diubah.');
        $this->assertTrue(Hash::check(self::NEW_PASSWORD, $user->fresh()->password));
        $this->assertNotSame('old-remember-token', $user->fresh()->getRememberToken());
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $user->email]);

        $this->post($reset, [
            ...$this->payload($user),
            'password' => 'Percobaan-Ulang',
            'password_confirmation' => 'Percobaan-Ulang',
        ])->assertRedirect(route('password.request'))->assertSessionHasErrors('link');
        $this->assertTrue(Hash::check(self::NEW_PASSWORD, $user->fresh()->password));

        $this->post(route('login.store'), ['role' => $role, 'email' => $user->email, 'password' => self::OLD_PASSWORD])
            ->assertSessionHasErrors('email');
        $this->post(route('login.store'), ['role' => $role, 'email' => $user->email, 'password' => self::NEW_PASSWORD])
            ->assertRedirect(route($dashboard));
        $this->assertAuthenticatedAs($user);
    }

    public function test_requests_for_known_unknown_and_admin_addresses_have_identical_public_responses(): void
    {
        Notification::fake();
        $user = User::factory()->jobSeeker()->create();
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $known = $this->post(route('password.email'), ['email' => $user->email])->assertRedirect(route('password.request'));
        $message = $known->getSession()->get('status');

        foreach (['unregistered@example.test', $admin->email, $user->email] as $email) {
            $this->post(route('password.email'), ['email' => $email])
                ->assertRedirect(route('password.request'))->assertSessionHas('status', $message);
        }
        Notification::assertSentToTimes($user, PasswordRecoveryLink::class, 1);
        Notification::assertNotSentTo($admin, PasswordRecoveryLink::class);
        $this->assertDatabaseCount('password_reset_tokens', 1);

        $this->post(route('password.email'), ['email' => 'bukan-email'])->assertSessionHasErrors('email');
    }

    public function test_job_is_enqueued_for_every_valid_address_and_requests_are_rate_limited(): void
    {
        Queue::fake();
        $user = User::factory()->employer()->create();

        foreach ([$user->email, 'other@example.test', $user->email, 'other@example.test', $user->email] as $email) {
            $this->post(route('password.email'), ['email' => $email])->assertRedirect(route('password.request'));
        }

        $this->post(route('password.email'), ['email' => 'other@example.test'])->assertTooManyRequests();
        Queue::assertPushed(SendPasswordRecoveryLink::class, 5);
        $this->travel(61)->seconds();
        $this->post(route('password.email'), ['email' => 'other@example.test'])->assertRedirect(route('password.request'));
        Queue::assertPushed(SendPasswordRecoveryLink::class, 6);
    }

    public function test_expired_link_and_wrong_email_show_recovery_action_without_changing_password(): void
    {
        Notification::fake();
        $user = User::factory()->jobSeeker()->create(['password' => self::OLD_PASSWORD]);
        $other = User::factory()->employer()->create(['password' => self::OLD_PASSWORD]);
        $token = Password::broker('users')->createToken($user);
        $form = route('password.reset', ['token' => $token, 'email' => $user->email]);
        $submit = route('password.update', ['token' => $token]);

        $this->post($submit, $this->payload($other))->assertRedirect(route('password.request'))->assertSessionHasErrors('link');
        $this->get(route('password.reset', ['token' => 'tidak-valid', 'email' => $user->email]))
            ->assertRedirect(route('password.request'))->assertSessionHasErrors('link');
        $this->travel(61)->minutes();
        $this->get($form)->assertRedirect(route('password.request'))->assertSessionHasErrors('link');
        $this->get(route('password.request'))->assertSeeText('Minta tautan baru');
        $this->post($submit, $this->payload($user))->assertRedirect(route('password.request'))->assertSessionHasErrors('link');
        $this->assertTrue(Hash::check(self::OLD_PASSWORD, $user->fresh()->password));
        $this->assertTrue(Hash::check(self::OLD_PASSWORD, $other->fresh()->password));
        $this->post(route('password.email'), ['email' => $user->email])->assertRedirect(route('password.request'));
        $newToken = Notification::sent($user, PasswordRecoveryLink::class)->sole()->token;
        $this->assertNotSame($token, $newToken);
        $this->get(route('password.reset', ['token' => $newToken, 'email' => $user->email]))->assertOk();
    }

    public function test_invalid_password_preserves_token_and_reset_attempts_are_rate_limited(): void
    {
        $user = User::factory()->employer()->create(['password' => self::OLD_PASSWORD]);
        $token = Password::broker('users')->createToken($user);
        $submit = route('password.update', ['token' => $token]);
        $form = route('password.reset', ['token' => $token, 'email' => $user->email]);

        foreach ([
            ['password' => 'singkat', 'password_confirmation' => 'singkat'],
            ['password_confirmation' => 'tidak cocok'],
            ['password' => str_repeat('é', 37), 'password_confirmation' => str_repeat('é', 37)],
        ] as $changes) {
            $this->post($submit, array_replace($this->payload($user), $changes))
                ->assertRedirect($form)->assertSessionHasErrors('password')->assertSessionMissing('_old_input.password');
        }
        $this->assertTrue(Password::broker('users')->tokenExists($user, $token));
        $this->assertTrue(Hash::check(self::OLD_PASSWORD, $user->fresh()->password));

        $invalid = route('password.update', ['token' => str_repeat('a', 64)]);
        $this->post($invalid, $this->payload($user))->assertRedirect(route('password.request'));
        $this->post($invalid, $this->payload($user))->assertRedirect(route('password.request'));
        $this->post($submit, $this->payload($user))->assertTooManyRequests();
        $this->travel(61)->seconds();
        $this->post($submit, $this->payload($user))->assertRedirect(route('login'));
    }

    public function test_outgoing_email_uses_configured_site_origin(): void
    {
        config(['app.url' => 'https://mitrakerja.example.test']);
        $user = User::factory()->jobSeeker()->create();

        $this->post(route('password.email'), ['email' => $user->email])->assertRedirect(route('password.request'));
        $messages = Mail::mailer('array')->getSymfonyTransport()->messages();
        $this->assertCount(1, $messages);
        $message = $messages->sole()->getOriginalMessage();
        $this->assertSame($user->email, $message->getTo()[0]->getAddress());
        $this->assertStringContainsString('https://mitrakerja.example.test/atur-ulang-kata-sandi/', $message->getHtmlBody());
    }

    private function payload(User $user): array
    {
        return [
            'email' => $user->email,
            'password' => self::NEW_PASSWORD,
            'password_confirmation' => self::NEW_PASSWORD,
        ];
    }
}
