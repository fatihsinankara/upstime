<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ChannelType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\NotificationChannelRequest;
use App\Models\NotificationChannel;
use App\Notifications\ChannelNotifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Throwable;

class NotificationChannelController extends Controller
{
    public function index(): View
    {
        return view('admin.channels.index', [
            'channels' => NotificationChannel::orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.channels.form', [
            'channel' => new NotificationChannel(['type' => ChannelType::Mail, 'is_active' => true, 'config' => []]),
        ]);
    }

    public function store(NotificationChannelRequest $request): RedirectResponse
    {
        NotificationChannel::create([
            'type' => $request->type(),
            'name' => $request->validated('name'),
            'config' => $request->config(),
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()->route('admin.channels.index')->with('success', __('admin.channels.created'));
    }

    public function edit(NotificationChannel $channel): View
    {
        return view('admin.channels.form', ['channel' => $channel]);
    }

    public function update(NotificationChannelRequest $request, NotificationChannel $channel): RedirectResponse
    {
        $channel->update([
            'name' => $request->validated('name'),
            'config' => $request->config(),
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()->route('admin.channels.index')->with('success', __('admin.channels.updated'));
    }

    public function destroy(NotificationChannel $channel): RedirectResponse
    {
        $channel->delete();

        return redirect()->route('admin.channels.index')->with('success', __('admin.channels.deleted'));
    }

    public function test(NotificationChannel $channel): RedirectResponse
    {
        $notifier = ChannelNotifier::class;

        if (! class_exists($notifier)) {
            return back()->with('error', __('admin.channels.test_unavailable'));
        }

        try {
            app($notifier)->sendTest($channel);
        } catch (Throwable $e) {
            report($e);

            return back()->with('error', __('admin.channels.test_failed', ['message' => $e->getMessage()]));
        }

        return back()->with('success', __('admin.channels.test_sent', ['name' => $channel->name]));
    }
}
