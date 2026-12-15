<?php

namespace Tests\Feature\Admin;

use App\Enums\TagColor;
use App\Models\Monitor;
use App\Models\Tag;

class TagTest extends AdminTestCase
{
    public function test_index_and_crud(): void
    {
        $this->signIn()->get(route('admin.tags.index'))->assertOk();
        $this->get(route('admin.tags.create'))->assertOk();

        $this->post(route('admin.tags.store'), ['name' => 'Zireael', 'color' => 'violet'])
            ->assertRedirect(route('admin.tags.index'));

        $tag = Tag::firstOrFail();
        $this->assertSame(TagColor::Violet, $tag->color);

        $this->get(route('admin.tags.index'))->assertSee('Zireael');
        $this->get(route('admin.tags.edit', $tag))->assertOk()->assertSee('Zireael');

        $this->put(route('admin.tags.update', $tag), ['name' => 'Zireael 2', 'color' => 'teal', 'sort_order' => 5])
            ->assertRedirect(route('admin.tags.index'));

        $tag->refresh();
        $this->assertSame('Zireael 2', $tag->name);
        $this->assertSame(TagColor::Teal, $tag->color);
        $this->assertSame(5, $tag->sort_order);

        $this->delete(route('admin.tags.destroy', $tag))->assertRedirect(route('admin.tags.index'));
        $this->assertModelMissing($tag);
    }

    public function test_validation(): void
    {
        Tag::factory()->create(['name' => 'TR']);

        $this->signIn()->post(route('admin.tags.store'), ['name' => '', 'color' => 'red'])->assertSessionHasErrors('name');
        $this->post(route('admin.tags.store'), ['name' => str_repeat('a', 51), 'color' => 'red'])->assertSessionHasErrors('name');
        $this->post(route('admin.tags.store'), ['name' => 'tr', 'color' => 'red'])->assertSessionHasErrors('name');
        $this->post(route('admin.tags.store'), ['name' => 'X', 'color' => 'neon'])->assertSessionHasErrors('color');
        $this->post(route('admin.tags.store'), ['name' => 'X'])->assertSessionHasErrors('color');
    }

    public function test_updating_keeps_own_name(): void
    {
        $tag = Tag::factory()->create(['name' => 'TR', 'color' => 'red']);

        $this->signIn()->put(route('admin.tags.update', $tag), ['name' => 'TR', 'color' => 'green'])
            ->assertSessionHasNoErrors();
        $this->assertSame(TagColor::Green, $tag->fresh()->color);
    }

    public function test_deleting_a_tag_detaches_it_but_keeps_monitors(): void
    {
        $tag = Tag::factory()->create();
        $monitor = Monitor::factory()->create();
        $monitor->tags()->attach($tag);

        $this->signIn()->delete(route('admin.tags.destroy', $tag));

        $this->assertModelExists($monitor);
        $this->assertCount(0, $monitor->fresh()->tags);
        $this->assertDatabaseCount('monitor_tag', 0);
    }

    public function test_guests_are_redirected(): void
    {
        $this->get(route('admin.tags.index'))->assertRedirect(route('admin.login'));
    }
}
