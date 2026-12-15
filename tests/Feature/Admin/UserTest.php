<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Support\Facades\Hash;

class UserTest extends AdminTestCase
{
    public function test_pages_render(): void
    {
        $this->signIn()->get(route('admin.users.index'))->assertOk()->assertSee('admin@example.com');
        $this->get(route('admin.users.create'))->assertOk();
        $this->get(route('admin.users.edit', $this->admin))->assertOk();
    }

    public function test_create_user(): void
    {
        $this->signIn()->post(route('admin.users.store'), [
            'name' => 'Jane', 'email' => 'jane@example.com', 'password' => 'long-enough-1', 'password_confirmation' => 'long-enough-1',
        ])->assertRedirect(route('admin.users.index'));

        $user = User::where('email', 'jane@example.com')->firstOrFail();
        $this->assertTrue(Hash::check('long-enough-1', $user->password));
    }

    public function test_create_validation(): void
    {
        $this->signIn()->post(route('admin.users.store'), [
            'name' => 'Jane', 'email' => 'admin@example.com', 'password' => 'short', 'password_confirmation' => 'different',
        ])->assertSessionHasErrors(['email', 'password']);

        $this->post(route('admin.users.store'), ['name' => 'Jane', 'email' => 'jane@example.com'])->assertSessionHasErrors('password');
    }

    public function test_update_keeps_password_when_blank(): void
    {
        $user = User::factory()->create(['password' => 'original-pass']);

        $this->signIn()->put(route('admin.users.update', $user), ['name' => 'Renamed', 'email' => $user->email, 'password' => ''])
            ->assertRedirect(route('admin.users.index'));

        $user->refresh();
        $this->assertSame('Renamed', $user->name);
        $this->assertTrue(Hash::check('original-pass', $user->password));

        $this->put(route('admin.users.update', $user), [
            'name' => 'Renamed', 'email' => $user->email, 'password' => 'brand-new-pass', 'password_confirmation' => 'brand-new-pass',
        ]);
        $this->assertTrue(Hash::check('brand-new-pass', $user->fresh()->password));
    }

    public function test_can_delete_other_users_but_not_yourself(): void
    {
        $other = User::factory()->create();

        $this->signIn()->delete(route('admin.users.destroy', $other))->assertRedirect(route('admin.users.index'));
        $this->assertModelMissing($other);

        $this->delete(route('admin.users.destroy', $this->admin))->assertSessionHas('error');
        $this->assertModelExists($this->admin);
    }
}
