<?php

namespace App\Http\Controllers\Admin;

use App\Enums\IncidentImpact;
use App\Enums\IncidentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\IncidentRequest;
use App\Models\Incident;
use App\Models\Monitor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class IncidentController extends Controller
{
    public function index(Request $request): View
    {
        $filter = $request->query('status');

        $incidents = Incident::query()
            ->with('monitors')
            ->when($filter === 'open', fn ($q) => $q->unresolved())
            ->when($filter === 'resolved', fn ($q) => $q->where('status', IncidentStatus::Resolved->value))
            ->latest('started_at')
            ->paginate(20)
            ->withQueryString();

        return view('admin.incidents.index', ['incidents' => $incidents, 'filter' => $filter]);
    }

    public function create(): View
    {
        return view('admin.incidents.form', [
            'incident' => new Incident([
                'impact' => IncidentImpact::Minor,
                'status' => IncidentStatus::Investigating,
                'is_public' => true,
                'started_at' => now(),
            ]),
            'monitors' => Monitor::orderBy('name')->pluck('name', 'id'),
        ]);
    }

    public function store(IncidentRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $incident = Incident::create([
            'title' => $data['title'],
            'impact' => $data['impact'],
            'status' => IncidentStatus::Investigating,
            'is_auto' => false,
            'is_public' => $request->boolean('is_public', true),
            'started_at' => $data['started_at'],
        ]);

        $incident->monitors()->sync($data['monitors'] ?? []);
        $incident->addUpdate(IncidentStatus::from($data['status']), $data['message']);

        return redirect()->route('admin.incidents.show', $incident)->with('success', __('admin.incidents.created'));
    }

    public function show(Incident $incident): View
    {
        $incident->load(['monitors', 'updates']);

        return view('admin.incidents.show', ['incident' => $incident]);
    }

    public function edit(Incident $incident): View
    {
        return view('admin.incidents.form', [
            'incident' => $incident->load('monitors'),
            'monitors' => Monitor::orderBy('name')->pluck('name', 'id'),
        ]);
    }

    public function update(IncidentRequest $request, Incident $incident): RedirectResponse
    {
        $data = $request->validated();

        $incident->update([
            'title' => $data['title'],
            'impact' => $data['impact'],
            'is_public' => $request->boolean('is_public', true),
            'started_at' => $data['started_at'],
        ]);

        $incident->monitors()->sync($data['monitors'] ?? []);

        return redirect()->route('admin.incidents.show', $incident)->with('success', __('admin.incidents.updated'));
    }

    public function destroy(Incident $incident): RedirectResponse
    {
        $incident->delete();

        return redirect()->route('admin.incidents.index')->with('success', __('admin.incidents.deleted'));
    }
}
