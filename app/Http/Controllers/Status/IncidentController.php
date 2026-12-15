<?php

namespace App\Http\Controllers\Status;

use App\Http\Controllers\Controller;
use App\Services\StatusPage\StatusPageQuery;
use Illuminate\Http\Request;
use Illuminate\View\View;

class IncidentController extends Controller
{
    public function index(Request $request, StatusPageQuery $query): View
    {
        $page = max(1, (int) $request->query('page', 1));

        return view('status.incidents.index', $query->incidentHistory($page) + ['page' => $page]);
    }

    public function show(string $incident, StatusPageQuery $query): View
    {
        $incident = $query->findIncident($incident) ?? abort(404);

        return view('status.incidents.show', ['incident' => $incident]);
    }
}
