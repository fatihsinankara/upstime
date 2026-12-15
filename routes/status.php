<?php

use App\Http\Controllers\Status\BadgeController;
use App\Http\Controllers\Status\IncidentController;
use App\Http\Controllers\Status\MaintenanceController;
use App\Http\Controllers\Status\StatusApiController;
use App\Http\Controllers\Status\StatusPageController;
use Illuminate\Support\Facades\Route;

/*
| Public status page (the home page).
*/

Route::get('/', StatusPageController::class)->name('status.index');
Route::get('/incidents', [IncidentController::class, 'index'])->name('status.incidents.index');
Route::get('/incidents/{incident}', [IncidentController::class, 'show'])->name('status.incidents.show');
Route::get('/maintenances/{maintenance}', [MaintenanceController::class, 'show'])->name('status.maintenances.show');

Route::get('/api/status', StatusApiController::class)->middleware('throttle:120,1')->name('status.api');
Route::get('/badge/{monitor}.svg', BadgeController::class)->name('status.badge');
