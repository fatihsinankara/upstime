<?php

namespace App\Http\Controllers\Admin;

use App\Enums\IncidentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\IncidentUpdateRequest;
use App\Models\Incident;
use App\Models\IncidentUpdate;
use Illuminate\Http\RedirectResponse;

class IncidentUpdateController extends Controller
{
    public function store(IncidentUpdateRequest $request, Incident $incident): RedirectResponse
    {
        $incident->addUpdate(IncidentStatus::from($request->validated('status')), $request->validated('message'));

        return redirect()->route('admin.incidents.show', $incident)->with('success', __('admin.incidents.update_added'));
    }

    public function destroy(Incident $incident, IncidentUpdate $update): RedirectResponse
    {
        abort_unless($update->incident_id === $incident->id, 404);

        $update->delete();

        // Keep the incident status in step with its newest remaining entry.
        $latest = $incident->updates()->first();

        if ($latest) {
            $incident->forceFill([
                'status' => $latest->status,
                'resolved_at' => $latest->status === IncidentStatus::Resolved ? ($incident->resolved_at ?? now()) : null,
            ])->save();
        }

        return redirect()->route('admin.incidents.show', $incident)->with('success', __('admin.incidents.update_deleted'));
    }
}
