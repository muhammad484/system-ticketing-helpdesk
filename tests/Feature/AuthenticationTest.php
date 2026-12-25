<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\InteractsWithHelpdesk;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use InteractsWithHelpdesk, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedMaster();
    }

    public function test_guests_are_redirected_to_login(): void
    {
        foreach (['/', '/tickets', '/tickets/create', '/settings', '/reports', '/master/users'] as $uri) {
            $this->get($uri)->assertRedirect('/login');
        }
    }

    public function test_login_page_shows_demo_buttons_when_enabled(): void
    {
        $this->get('/login')->assertOk()->assertSee('akun demo');

        config(['helpdesk.demo_login.enabled' => false]);

        $this->get('/login')->assertOk()->assertDontSee('akun demo');
    }

    public function test_user_can_login_with_email_and_password(): void
    {
        $user = $this->employee(['email' => 'budi@example.test', 'password' => 'secret-pass']);

        $this->post('/login', ['email' => 'budi@example.test', 'password' => 'secret-pass'])
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_login_fails_with_wrong_password(): void
    {
        $this->employee(['email' => 'budi@example.test', 'password' => 'secret-pass']);

        $this->from('/login')
            ->post('/login', ['email' => 'budi@example.test', 'password' => 'salah'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_login_is_rate_limited_after_five_failures(): void
    {
        $this->employee(['email' => 'budi@example.test', 'password' => 'secret-pass']);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => 'budi@example.test', 'password' => 'salah']);
        }

        // Percobaan ke-6 ditolak walau password benar.
        $this->post('/login', ['email' => 'budi@example.test', 'password' => 'secret-pass'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_demo_login_signs_in_each_role(): void
    {
        $accounts = [
            'admin' => $this->admin(['email' => 'admin@helpdesk.test']),
            'it_support' => $this->support(['email' => 'support@helpdesk.test']),
            'user' => $this->employee(['email' => 'user@helpdesk.test']),
        ];

        foreach ($accounts as $role => $user) {
            $this->post("/login/demo/{$role}")->assertRedirect(route('dashboard'));
            $this->assertAuthenticatedAs($user);
            $this->post('/logout');
        }
    }

    public function test_demo_login_is_unavailable_when_disabled_or_unknown(): void
    {
        $this->admin(['email' => 'admin@helpdesk.test']);

        $this->post('/login/demo/superuser')->assertNotFound();

        config(['helpdesk.demo_login.enabled' => false]);

        $this->post('/login/demo/admin')->assertNotFound();
        $this->assertGuest();
    }

    public function test_logout_ends_the_session(): void
    {
        $this->actingAs(User::factory()->user()->create())
            ->post('/logout')
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }
}
