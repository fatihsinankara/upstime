<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Support\Facades\Hash;

class AuthTest extends AdminTestCase
{
    public function test_guests_are_redirected_to_login(): void
    {
        foreach (['dashboard', 'monitors.index', 'groups.index', 'incidents.index', 'maintenances.index', 'channels.index', 'settings.edit', 'users.index', 'profile.edit'] as $route) {
            $this->get(route('admin.'.$route))->assertRedirect(route('admin.login'));
        }
    }

    public function test_login_page_renders(): void
    {
        $this->get(route('admin.login'))->assertOk()->assertSee('name="password"', false);
    }

    public function test_there_is_no_public_registration(): void
    {
        $this->get('/register')->assertNotFound();
        $this->get('/admin/register')->assertNotFound();
    }

    public function test_user_can_log_in_and_session_is_regenerated(): void
    {
        User::factory()->create(['email' => 'jane@example.com', 'password' => Hash::make('secret-pass')]);

        $this->get(route('admin.login'));
        $before = session()->getId();

        $this->post(route('admin.login.store'), ['email' => 'jane@example.com', 'password' => 'secret-pass'])
            ->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticated();
        $this->assertNotSame($before, session()->getId());
    }

    public function test_wrong_credentials_show_a_generic_error(): void
    {
        $this->post(route('admin.login.store'), ['email' => 'admin@example.com', 'password' => 'wrong'])
            ->assertSessionHasErrors(['email' => __('auth.failed')]);

        $this->post(route('admin.login.store'), ['email' => 'nobody@example.com', 'password' => 'wrong'])
            ->assertSessionHasErrors(['email' => __('auth.failed')]);

        $this->assertGuest();
    }

    public function test_login_is_rate_limited(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post(route('admin.login.store'), ['email' => 'admin@example.com', 'password' => 'wrong'])
                ->assertSessionHasErrors('email');
        }

        $this->post(route('admin.login.store'), ['email' => 'admin@example.com', 'password' => 'wrong'])
            ->assertStatus(429);
    }

    public function test_logout(): void
    {
        $this->signIn()->post(route('admin.logout'))->assertRedirect(route('admin.login'));

        $this->assertGuest();
    }

    public function test_authenticated_users_skip_the_login_page(): void
    {
        $this->signIn()->get(route('admin.login'))->assertRedirect(route('admin.dashboard'));
    }
}
