<?php

namespace App\Http\Controllers\Admin;

use App\Enums\TagColor;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\TagRequest;
use App\Models\Tag;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class TagController extends Controller
{
    public function index(): View
    {
        return view('admin.tags.index', [
            'tags' => Tag::ordered()->withCount('monitors')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.tags.form', [
            'tag' => new Tag(['color' => TagColor::Gray, 'sort_order' => (int) Tag::max('sort_order') + 1]),
        ]);
    }

    public function store(TagRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['sort_order'] = (int) ($data['sort_order'] ?? Tag::max('sort_order') + 1);

        Tag::create($data);

        return redirect()->route('admin.tags.index')->with('success', __('admin.tags.created'));
    }

    public function edit(Tag $tag): View
    {
        return view('admin.tags.form', ['tag' => $tag]);
    }

    public function update(TagRequest $request, Tag $tag): RedirectResponse
    {
        $data = $request->validated();
        $data['sort_order'] = (int) ($data['sort_order'] ?? $tag->sort_order);

        $tag->update($data);

        return redirect()->route('admin.tags.index')->with('success', __('admin.tags.updated'));
    }

    public function destroy(Tag $tag): RedirectResponse
    {
        $tag->monitors()->detach();
        $tag->delete();

        return redirect()->route('admin.tags.index')->with('success', __('admin.tags.deleted'));
    }
}
