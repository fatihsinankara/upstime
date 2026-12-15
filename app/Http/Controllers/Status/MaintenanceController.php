<?php

namespace App\Http\Controllers\Status;

use App\Http\Controllers\Controller;
use App\Services\StatusPage\StatusPageQuery;
use Illuminate\View\View;

class MaintenanceController extends Controller
{
    public function show(string $maintenance, StatusPageQuery $query): View
    {
        $maintenance = $query->findMaintenance($maintenance) ?? abort(404);

        return view('status.maintenances.show', ['maintenance' => $maintenance]);
    }
}
