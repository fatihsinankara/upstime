<?php

namespace Tests\Feature\Admin;

use App\Models\Group;
use App\Models\Monitor;

class GroupTest extends AdminTestCase
{
    public function test_index_and_crud(): void
    {
        $this->signIn()->get(route('admin.groups.index'))->assertOk();
        $this->get(route('admin.groups.create'))->assertOk();

        $this->post(route('admin.groups.store'), ['name' => 'Core Services', 'description' => 'Main', 'is_visible' => 1, 'is_collapsed' => 0])
            ->assertRedirect(route('admin.groups.index'));

        $group = Group::firstOrFail();
        $this->assertSame('core-services', $group->slug);
        $this->assertTrue($group->is_visible);

        $this->get(route('admin.groups.edit', $group))->assertOk()->assertSee('Core Services');

        $this->put(route('admin.groups.update', $group), ['name' => 'Platform', 'slug' => 'platform', 'is_visible' => 0, 'is_collapsed' => 1])
            ->assertRedirect(route('admin.groups.index'));

        $group->refresh();
        $this->assertSame('Platform', $group->name);
        $this->assertSame('platform', $group->slug);
        $this->assertFalse($group->is_visible);
        $this->assertTrue($group->is_collapsed);

        $this->delete(route('admin.groups.destroy', $group))->assertRedirect(route('admin.groups.index'));
        $this->assertModelMissing($group);
    }

    public function test_name_is_required_and_slug_unique(): void
    {
        Group::factory()->create(['slug' => 'taken']);

        $this->signIn()->post(route('admin.groups.store'), ['name' => ''])->assertSessionHasErrors('name');
        $this->post(route('admin.groups.store'), ['name' => 'X', 'slug' => 'taken'])->assertSessionHasErrors('slug');
    }

    public function test_new_groups_are_appended(): void
    {
        $this->signIn();
        $this->post(route('admin.groups.store'), ['name' => 'First']);
        $this->post(route('admin.groups.store'), ['name' => 'Second']);

        $this->assertSame(['First', 'Second'], Group::ordered()->pluck('name')->all());
    }

    public function test_groups_can_be_moved_up_and_down(): void
    {
        $a = Group::factory()->create(['name' => 'A', 'sort_order' => 0]);
        $b = Group::factory()->create(['name' => 'B', 'sort_order' => 0]);
        $c = Group::factory()->create(['name' => 'C', 'sort_order' => 0]);

        $this->signIn()->post(route('admin.groups.move', [$c, 'up']))->assertRedirect();
        $this->assertSame(['A', 'C', 'B'], Group::ordered()->pluck('name')->all());

        $this->post(route('admin.groups.move', [$a, 'down']));
        $this->assertSame(['C', 'A', 'B'], Group::ordered()->pluck('name')->all());

        // Moving past the edges is a no-op.
        $this->post(route('admin.groups.move', [$c, 'up']));
        $this->assertSame(['C', 'A', 'B'], Group::ordered()->pluck('name')->all());

        $this->post(route('admin.groups.move', [$a, 'sideways']))->assertNotFound();
    }

    public function test_deleting_a_group_keeps_its_monitors(): void
    {
        $group = Group::factory()->create();
        $monitor = Monitor::factory()->create(['group_id' => $group->id]);

        $this->signIn()->delete(route('admin.groups.destroy', $group));

        $this->assertNull($monitor->fresh()->group_id);
    }
}
