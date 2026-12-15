<?php

namespace Tests\Feature\Admin;

use Illuminate\Support\Facades\Hash;

class ProfileTest extends AdminTestCase
{
    public function test_profile_page_renders(): void
    {
        $this->signIn()->get(route('admin.profile.edit'))->assertOk()->assertSee('admin@example.com');
    }

    public function test_name_can_change_without_current_password(): void
    {
        $this->signIn()->put(route('admin.profile.update'), ['name' => 'New Name', 'email' => $this->admin->email])
            ->assertRedirect(route('admin.profile.edit'));

        $this->assertSame('New Name', $this->admin->fresh()->name);
    }

    public function test_password_change_requires_current_password(): void
    {
        $this->admin->update(['password' => 'old-password']);

        $this->signIn()->put(route('admin.profile.update'), [
            'name' => $this->admin->name, 'email' => $this->admin->email,
            'password' => 'new-password-1', 'password_confirmation' => 'new-password-1',
        ])->assertSessionHasErrors('current_password');

        $this->put(route('admin.profile.update'), [
            'name' => $this->admin->name, 'email' => $this->admin->email,
            'current_password' => 'wrong', 'password' => 'new-password-1', 'password_confirmation' => 'new-password-1',
        ])->assertSessionHasErrors('current_password');

        $this->assertTrue(Hash::check('old-password', $this->admin->fresh()->password));

        $this->put(route('admin.profile.update'), [
            'name' => $this->admin->name, 'email' => $this->admin->email,
            'current_password' => 'old-password', 'password' => 'new-password-1', 'password_confirmation' => 'new-password-1',
        ])->assertRedirect(route('admin.profile.edit'));

        $this->assertTrue(Hash::check('new-password-1', $this->admin->fresh()->password));
    }

    public function test_changing_email_requires_current_password(): void
    {
        $this->admin->update(['password' => 'old-password']);

        $this->signIn()->put(route('admin.profile.update'), ['name' => 'X', 'email' => 'changed@example.com'])
            ->assertSessionHasErrors('current_password');

        $this->put(route('admin.profile.update'), ['name' => 'X', 'email' => 'changed@example.com', 'current_password' => 'old-password'])
            ->assertSessionDoesntHaveErrors();

        $this->assertSame('changed@example.com', $this->admin->fresh()->email);
    }
}
