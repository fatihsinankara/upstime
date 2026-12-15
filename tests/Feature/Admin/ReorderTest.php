<?php

namespace Tests\Feature\Admin;

use App\Models\Group;
use App\Models\Monitor;
use App\Models\Tag;

class ReorderTest extends AdminTestCase
{
    public function test_guests_cannot_reorder(): void
    {
        $this->postJson(route('admin.reorder', 'tags'), ['ids' => [1]])->assertUnauthorized();
    }

    public function test_tags_are_reordered(): void
    {
        [$a, $b, $c] = Tag::factory()->count(3)->sequence(
            ['name' => 'A', 'sort_order' => 0],
            ['name' => 'B', 'sort_order' => 1],
            ['name' => 'C', 'sort_order' => 2],
        )->create();

        $this->actingAs($this->admin)
            ->postJson(route('admin.reorder', 'tags'), ['ids' => [$c->id, $a->id, $b->id]])
            ->assertOk()
            ->assertJson(['ok' => true]);

        $this->assertSame(['C', 'A', 'B'], Tag::ordered()->pluck('name')->all());
    }

    public function test_monitor_tags_follow_the_tag_order(): void
    {
        $monitor = Monitor::factory()->create();
        $tr = Tag::factory()->create(['name' => 'TR', 'sort_order' => 1]);
        $server = Tag::factory()->create(['name' => 'Zireael', 'sort_order' => 0]);
        $monitor->tags()->attach([$tr->id, $server->id]);

        $this->actingAs($this->admin)
            ->postJson(route('admin.reorder', 'tags'), ['ids' => [$tr->id, $server->id]])
            ->assertOk();

        $this->assertSame(['TR', 'Zireael'], $monitor->fresh()->tags->pluck('name')->all());
    }

    public function test_groups_and_monitors_are_reordered(): void
    {
        $first = Group::factory()->create(['sort_order' => 0]);
        $second = Group::factory()->create(['sort_order' => 1]);
        $x = Monitor::factory()->for($first)->create(['name' => 'X', 'sort_order' => 0]);
        $y = Monitor::factory()->for($first)->create(['name' => 'Y', 'sort_order' => 1]);

        $this->actingAs($this->admin)->postJson(route('admin.reorder', 'groups'), ['ids' => [$second->id, $first->id]])->assertOk();
        $this->actingAs($this->admin)->postJson(route('admin.reorder', 'monitors'), ['ids' => [$y->id, $x->id]])->assertOk();

        $this->assertSame([$second->id, $first->id], Group::ordered()->pluck('id')->all());
        $this->assertSame(['Y', 'X'], $first->fresh()->monitors->pluck('name')->all());
    }

    public function test_invalid_payloads_are_rejected(): void
    {
        $this->actingAs($this->admin)->postJson(route('admin.reorder', 'tags'), ['ids' => []])->assertUnprocessable();
        $this->actingAs($this->admin)->postJson(route('admin.reorder', 'tags'), ['ids' => ['a']])->assertUnprocessable();
        $this->actingAs($this->admin)->post('/admin/reorder/users', ['ids' => [1]])->assertNotFound();
    }

    public function test_groups_page_lists_monitors_for_ordering(): void
    {
        $group = Group::factory()->create(['name' => 'Web']);
        Monitor::factory()->for($group)->create(['name' => 'Website']);
        Monitor::factory()->create(['group_id' => null, 'name' => 'Loose one']);

        $this->actingAs($this->admin)->get(route('admin.groups.index'))
            ->assertOk()
            ->assertSee('Website')
            ->assertSee('Loose one')
            ->assertSee('reorder\\/monitors', false);
    }
}
