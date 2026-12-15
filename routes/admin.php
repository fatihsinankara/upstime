<?php

use App\Http\Controllers\Admin\Auth\LoginController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\GroupController;
use App\Http\Controllers\Admin\IncidentController;
use App\Http\Controllers\Admin\IncidentUpdateController;
use App\Http\Controllers\Admin\MaintenanceController;
use App\Http\Controllers\Admin\MonitorController;
use App\Http\Controllers\Admin\NotificationChannelController;
use App\Http\Controllers\Admin\ProfileController;
use App\Http\Controllers\Admin\ReorderController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\TagController;
use App\Http\Controllers\Admin\UserController;
use Illuminate\Support\Facades\Route;

/*
| Admin panel. Loaded with prefix "admin" and name prefix "admin." (bootstrap/app.php).
*/

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:5,1')->name('login.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/', DashboardController::class)->name('dashboard');

    Route::post('/reorder/{type}', ReorderController::class)
        ->whereIn('type', ['groups', 'monitors', 'tags'])->name('reorder');

    Route::resource('groups', GroupController::class)->except('show');
    Route::post('/groups/{group}/move/{direction}', [GroupController::class, 'move'])
        ->whereIn('direction', ['up', 'down'])->name('groups.move');

    Route::resource('monitors', MonitorController::class);
    Route::post('/monitors/{monitor}/check', [MonitorController::class, 'check'])->name('monitors.check');
    Route::post('/monitors/{monitor}/toggle', [MonitorController::class, 'toggle'])->name('monitors.toggle');

    Route::resource('tags', TagController::class)->except('show');

    Route::resource('incidents', IncidentController::class);
    Route::post('/incidents/{incident}/updates', [IncidentUpdateController::class, 'store'])->name('incidents.updates.store');
    Route::delete('/incidents/{incident}/updates/{update}', [IncidentUpdateController::class, 'destroy'])->name('incidents.updates.destroy');

    Route::resource('maintenances', MaintenanceController::class)->except('show');

    Route::resource('channels', NotificationChannelController::class)->except('show');
    Route::post('/channels/{channel}/test', [NotificationChannelController::class, 'test'])->name('channels.test');

    Route::get('/settings', [SettingController::class, 'edit'])->name('settings.edit');
    Route::put('/settings', [SettingController::class, 'update'])->name('settings.update');

    Route::resource('users', UserController::class)->except('show');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
});
