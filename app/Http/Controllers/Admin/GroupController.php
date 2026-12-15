<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\GroupRequest;
use App\Models\Group;
use App\Models\Monitor;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class GroupController extends Controller
{
    public function index(): View
    {
        return view('admin.groups.index', [
            'groups' => Group::ordered()->withCount('monitors')->with('monitors.tags')->get(),
            'ungrouped' => Monitor::query()->whereNull('group_id')->with('tags')
                ->orderBy('sort_order')->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.groups.form', [
            'group' => new Group(['is_visible' => true, 'is_collapsed' => false]),
        ]);
    }

    public function store(GroupRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['sort_order'] = (int) Group::max('sort_order') + 1;
        $data['slug'] = $data['slug'] ?? null;

        Group::create($data);

        return redirect()->route('admin.groups.index')->with('success', __('admin.groups.created'));
    }

    public function edit(Group $group): View
    {
        return view('admin.groups.form', ['group' => $group]);
    }

    public function update(GroupRequest $request, Group $group): RedirectResponse
    {
        $data = $request->validated();

        // An emptied slug is regenerated from the name by the model.
        $data['slug'] = $data['slug'] ?? null;

        $group->update($data);

        return redirect()->route('admin.groups.index')->with('success', __('admin.groups.updated'));
    }

    public function destroy(Group $group): RedirectResponse
    {
        $group->delete();

        return redirect()->route('admin.groups.index')->with('success', __('admin.groups.deleted'));
    }

    public function move(Group $group, string $direction): RedirectResponse
    {
        $groups = Group::ordered()->get()->values();
        $index = $groups->search(fn (Group $g) => $g->is($group));
        $swap = $direction === 'up' ? $index - 1 : $index + 1;

        if ($index !== false && isset($groups[$swap])) {
            $reordered = $groups->all();
            [$reordered[$index], $reordered[$swap]] = [$reordered[$swap], $reordered[$index]];

            // Re-number every group so equal sort_order values never cause ties.
            foreach ($reordered as $position => $item) {
                if ($item->sort_order !== $position) {
                    $item->update(['sort_order' => $position]);
                }
            }
        }

        return back();
    }
}
