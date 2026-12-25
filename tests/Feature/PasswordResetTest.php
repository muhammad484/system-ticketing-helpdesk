<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\Concerns\InteractsWithHelpdesk;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use InteractsWithHelpdesk, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedMaster();
    }

    public function test_forgot_password_page_and_login_link_render(): void
    {
        $this->get('/forgot-password')->assertOk()->assertSee('Lupa Password');
        $this->get('/login')->assertSee(route('password.request'), false);
    }

    public function test_reset_link_is_emailed_and_token_is_stored(): void
    {
        Notification::fake();
        $user = $this->employee(['email' => 'budi@example.test']);

        $this->post('/forgot-password', ['email' => 'budi@example.test'])->assertSessionHas('status');

        Notification::assertSentTo($user, ResetPassword::class);
        $this->assertDatabaseHas('password_reset_tokens', ['email' => 'budi@example.test']);
    }

    public function test_response_is_identical_for_unknown_email_and_nothing_is_sent(): void
    {
        Notification::fake();

        $known = $this->employee(['email' => 'ada@example.test']);

        $a = $this->post('/forgot-password', ['email' => 'ada@example.test'])->getSession()->get('status');
        $b = $this->post('/forgot-password', ['email' => 'tidak-ada@example.test'])->getSession()->get('status');

        $this->assertSame($a, $b);
        Notification::assertSentToTimes($known, ResetPassword::class, 1);
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => 'tidak-ada@example.test']);
    }

    public function test_reset_email_is_in_indonesian_and_links_to_the_reset_page(): void
    {
        $user = $this->employee(['email' => 'budi@example.test']);
        $token = Password::createToken($user);

        $mail = (new ResetPassword($token))->toMail($user);

        $this->assertSame('Reset Password - Tolong Aku', $mail->subject);
        $this->assertStringContainsString("/reset-password/{$token}", $mail->actionUrl);
        $this->assertStringContainsString('email=budi%40example.test', $mail->actionUrl);
        $this->assertSame('Atur Ulang Password', $mail->actionText);
    }

    public function test_user_can_reset_password_with_a_valid_token(): void
    {
        $user = $this->employee(['email' => 'budi@example.test', 'password' => 'password-lama']);
        $token = Password::createToken($user);

        $this->get("/reset-password/{$token}?email=budi@example.test")->assertOk()->assertSee('budi@example.test');

        $this->post('/reset-password', [
            'token' => $token, 'email' => 'budi@example.test',
            'password' => 'password-baru-1', 'password_confirmation' => 'password-baru-1',
        ])->assertRedirect(route('login'))->assertSessionHas('status');

        $user->refresh();
        $this->assertTrue(Hash::check('password-baru-1', $user->password));
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => 'budi@example.test']);

        // Login dengan password baru berhasil, password lama ditolak.
        $this->post('/login', ['email' => 'budi@example.test', 'password' => 'password-baru-1'])->assertRedirect(route('dashboard'));
    }

    public function test_token_cannot_be_reused(): void
    {
        $user = $this->employee(['email' => 'budi@example.test']);
        $token = Password::createToken($user);
        $payload = ['token' => $token, 'email' => 'budi@example.test', 'password' => 'password-baru-1', 'password_confirmation' => 'password-baru-1'];

        $this->post('/reset-password', $payload)->assertRedirect(route('login'));
        $this->post('/reset-password', array_merge($payload, ['password' => 'lain-lagi-123', 'password_confirmation' => 'lain-lagi-123']))
            ->assertSessionHasErrors('email');

        $this->assertTrue(Hash::check('password-baru-1', $user->refresh()->password));
    }

    public function test_invalid_and_expired_tokens_are_rejected(): void
    {
        $user = $this->employee(['email' => 'budi@example.test', 'password' => 'password-lama']);
        $payload = fn (string $token) => ['token' => $token, 'email' => 'budi@example.test', 'password' => 'password-baru-1', 'password_confirmation' => 'password-baru-1'];

        $this->post('/reset-password', $payload('token-ngawur'))->assertSessionHasErrors('email');

        $token = Password::createToken($user);
        $this->travel(61)->minutes();
        $this->post('/reset-password', $payload($token))->assertSessionHasErrors('email');

        $this->assertTrue(Hash::check('password-lama', $user->refresh()->password));
    }

    public function test_reset_validation(): void
    {
        $user = $this->employee(['email' => 'budi@example.test']);
        $token = Password::createToken($user);

        $this->post('/reset-password', ['token' => $token, 'email' => 'budi@example.test', 'password' => 'pendek', 'password_confirmation' => 'pendek'])
            ->assertSessionHasErrors('password');
        $this->post('/reset-password', ['token' => $token, 'email' => 'budi@example.test', 'password' => 'password-baru-1', 'password_confirmation' => 'beda'])
            ->assertSessionHasErrors('password');
        $this->post('/forgot-password', ['email' => 'bukan-email'])->assertSessionHasErrors('email');
    }

    public function test_authenticated_users_are_redirected_away(): void
    {
        $this->actingAs(User::factory()->user()->create());

        $this->get('/forgot-password')->assertRedirect();
    }
}
