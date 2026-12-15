<?php

namespace App\Http\Controllers\Admin;

use App\Enums\MonitorStatus;
use App\Enums\MonitorType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\MonitorRequest;
use App\Models\Group;
use App\Models\Monitor;
use App\Models\Tag;
use App\Monitoring\MonitorRunner;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

class MonitorController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status');
        $search = trim((string) $request->query('q'));

        $monitors = Monitor::query()
            ->with(['group', 'tags'])
            ->when($request->filled('tag'), fn ($query) => $query->whereHas('tags', fn ($q) => $q->whereKey((int) $request->query('tag'))))
            ->when($request->filled('group'), function ($query) use ($request) {
                $request->query('group') === 'none'
                    ? $query->whereNull('group_id')
                    : $query->where('group_id', (int) $request->query('group'));
            })
            ->when($status === 'paused', fn ($query) => $query->where('is_active', false))
            ->when($status && $status !== 'paused' && MonitorStatus::tryFrom($status), fn ($query) => $query->where('is_active', true)->where('status', $status))
            ->when($search !== '', fn ($query) => $query->where(fn ($q) => $q
                ->where('name', 'like', '%'.$search.'%')
                ->orWhere('target', 'like', '%'.$search.'%')))
            // Same order as the status page: by group, then the monitor's own position.
            ->orderByRaw('group_id is null')
            ->orderBy(Group::query()->select('sort_order')->whereColumn('groups.id', 'monitors.group_id'))
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('admin.monitors.index', [
            'monitors' => $monitors,
            'groups' => Group::ordered()->get(),
            'tags' => Tag::ordered()->get(),
            'filtered' => $request->filled('group') || $request->filled('tag') || $request->filled('status') || $search !== '',
        ]);
    }

    public function create(): View
    {
        return view('admin.monitors.form', [
            'monitor' => new Monitor([
                'type' => MonitorType::Http,
                'interval_seconds' => config('upstime.checks.default_interval'),
                'timeout' => config('upstime.checks.default_timeout'),
                'retries' => config('upstime.checks.default_retries'),
                'ssl_warn_days' => config('upstime.ssl.default_warn_days'),
                'heartbeat_grace' => config('upstime.heartbeat.default_grace'),
                'verify_ssl' => true,
                'follow_redirects' => true,
                'is_active' => true,
                'is_public' => true,
                'notify' => true,
            ]),
            'groups' => Group::ordered()->get(),
            'tags' => Tag::ordered()->get(),
        ]);
    }

    public function store(MonitorRequest $request): RedirectResponse
    {
        // next_check_at stays null so the engine picks the monitor up right away.
        $monitor = Monitor::create($request->payload());
        $monitor->tags()->sync($request->tagIds());

        return redirect()->route('admin.monitors.show', $monitor)
            ->with('success', __('admin.monitors.created'));
    }

    public function show(Monitor $monitor): View
    {
        $monitor->load(['group', 'tags']);

        $recent = $monitor->checks()->latest('checked_at')->latest('id')->limit(50)->get();

        return view('admin.monitors.show', [
            'monitor' => $monitor,
            'checks' => $monitor->checks()->latest('checked_at')->latest('id')->paginate(15),
            'series' => $recent->reverse()->pluck('response_time_ms')->all(),
            'uptime' => $this->uptime($monitor),
        ]);
    }

    public function edit(Monitor $monitor): View
    {
        return view('admin.monitors.form', [
            'monitor' => $monitor,
            'groups' => Group::ordered()->get(),
            'tags' => Tag::ordered()->get(),
        ]);
    }

    public function update(MonitorRequest $request, Monitor $monitor): RedirectResponse
    {
        $monitor->update($request->payload());
        $monitor->tags()->sync($request->tagIds());

        if ($monitor->wasChanged()) {
            $monitor->forceFill(['next_check_at' => null])->save();
        }

        return redirect()->route('admin.monitors.show', $monitor)
            ->with('success', __('admin.monitors.updated'));
    }

    public function destroy(Monitor $monitor): RedirectResponse
    {
        $monitor->delete();

        return redirect()->route('admin.monitors.index')
            ->with('success', __('admin.monitors.deleted'));
    }

    public function toggle(Monitor $monitor): RedirectResponse
    {
        $monitor->is_active = ! $monitor->is_active;

        if ($monitor->is_active) {
            $monitor->next_check_at = null;
        }

        $monitor->save();

        return back()->with('success', $monitor->is_active ? __('admin.monitors.resumed') : __('admin.monitors.paused'));
    }

    public function check(Monitor $monitor): RedirectResponse
    {
        if ($monitor->type === MonitorType::Heartbeat) {
            return back()->with('info', __('admin.monitors.check_heartbeat'));
        }

        $runner = MonitorRunner::class;

        if (! class_exists($runner)) {
            return back()->with('error', __('admin.monitors.check_unavailable'));
        }

        try {
            $check = app($runner)->run($monitor);
        } catch (Throwable $e) {
            report($e);

            return back()->with('error', __('admin.monitors.check_failed', ['message' => $e->getMessage()]));
        }

        $message = __('admin.monitors.checked', [
            'status' => $check->status->label(),
            'time' => $check->response_time_ms !== null ? $check->response_time_ms.' ms' : '—',
        ]);

        return back()->with($check->status->isOperational() ? 'success' : 'error', $message);
    }

    /**
     * Uptime percentages: 24h from raw checks, 7d / 30d from daily stats.
     *
     * @return array<string, float|null>
     */
    private function uptime(Monitor $monitor): array
    {
        $day = $monitor->checks()->where('checked_at', '>=', now()->subDay());
        $total = (clone $day)->count();
        $up = (clone $day)->whereIn('status', [MonitorStatus::Up->value, MonitorStatus::Degraded->value, MonitorStatus::Maintenance->value])->count();

        $result = ['24h' => $total > 0 ? round($up / $total * 100, 2) : null];

        foreach ([7, 30] as $days) {
            $stats = $monitor->dailyStats()->where('date', '>=', now()->subDays($days - 1)->toDateString())->get();
            $sum = $stats->sum('total_checks');
            $result[$days.'d'] = $sum > 0 ? round($stats->sum('up_checks') / $sum * 100, 2) : null;
        }

        return $result;
    }
}
