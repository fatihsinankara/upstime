<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\MaintenanceRequest;
use App\Models\Maintenance;
use App\Models\Monitor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Arr;
use Illuminate\View\View;

class MaintenanceController extends Controller
{
    public function index(): View
    {
        $all = Maintenance::with('monitors')->orderByDesc('starts_at')->get();

        return view('admin.maintenances.index', [
            'active' => $all->filter(fn (Maintenance $m) => $m->starts_at->isPast() && $m->ends_at->isFuture())->values(),
            'upcoming' => $all->filter(fn (Maintenance $m) => $m->starts_at->isFuture())->sortBy('starts_at')->values(),
            'past' => $all->filter(fn (Maintenance $m) => $m->ends_at->isPast())->values(),
        ]);
    }

    public function create(): View
    {
        return view('admin.maintenances.form', [
            'maintenance' => new Maintenance([
                'is_public' => true,
                'starts_at' => now()->addHour()->startOfHour(),
                'ends_at' => now()->addHours(2)->startOfHour(),
            ]),
            'monitors' => Monitor::orderBy('name')->pluck('name', 'id'),
        ]);
    }

    public function store(MaintenanceRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $maintenance = Maintenance::create([...Arr::except($data, 'monitors'), 'is_public' => $request->boolean('is_public', true)]);
        $maintenance->monitors()->sync($data['monitors'] ?? []);

        return redirect()->route('admin.maintenances.index')->with('success', __('admin.maintenances.created'));
    }

    public function edit(Maintenance $maintenance): View
    {
        return view('admin.maintenances.form', [
            'maintenance' => $maintenance->load('monitors'),
            'monitors' => Monitor::orderBy('name')->pluck('name', 'id'),
        ]);
    }

    public function update(MaintenanceRequest $request, Maintenance $maintenance): RedirectResponse
    {
        $data = $request->validated();

        $maintenance->update([...Arr::except($data, 'monitors'), 'is_public' => $request->boolean('is_public', true)]);
        $maintenance->monitors()->sync($data['monitors'] ?? []);

        return redirect()->route('admin.maintenances.index')->with('success', __('admin.maintenances.updated'));
    }

    public function destroy(Maintenance $maintenance): RedirectResponse
    {
        $maintenance->delete();

        return redirect()->route('admin.maintenances.index')->with('success', __('admin.maintenances.deleted'));
    }
}
