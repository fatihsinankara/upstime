<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CreateAdminCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_creates_an_admin_non_interactively(): void
    {
        $this->artisan('upstime:admin', ['--name' => 'Boss', '--email' => 'boss@example.com', '--password' => 'super-secret-1'])
            ->assertSuccessful();

        $user = User::where('email', 'boss@example.com')->firstOrFail();
        $this->assertSame('Boss', $user->name);
        $this->assertTrue(Hash::check('super-secret-1', $user->password));
    }

    public function test_updates_an_existing_admin(): void
    {
        User::factory()->create(['email' => 'boss@example.com', 'name' => 'Old']);

        $this->artisan('upstime:admin', ['--name' => 'New', '--email' => 'boss@example.com', '--password' => 'another-pass-1'])
            ->assertSuccessful();

        $this->assertSame(1, User::count());
        $this->assertSame('New', User::first()->name);
        $this->assertTrue(Hash::check('another-pass-1', User::first()->password));
    }

    public function test_prompts_for_missing_values(): void
    {
        $this->artisan('upstime:admin')
            ->expectsQuestion('Name', 'Prompted')
            ->expectsQuestion('E-mail', 'prompted@example.com')
            ->expectsQuestion('Password', 'prompted-pass-1')
            ->assertSuccessful();

        $this->assertDatabaseHas('users', ['email' => 'prompted@example.com', 'name' => 'Prompted']);
    }

    public function test_rejects_short_passwords(): void
    {
        $this->artisan('upstime:admin', ['--name' => 'A', '--email' => 'a@example.com', '--password' => 'short'])
            ->assertFailed();

        $this->assertSame(0, User::count());
    }
}
