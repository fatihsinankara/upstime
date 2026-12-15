<?php

use App\Http\Controllers\HeartbeatController;
use App\Http\Controllers\LocaleController;
use Illuminate\Support\Facades\Route;

Route::get('/locale/{locale}', LocaleController::class)->name('locale.switch');

// Push endpoint for heartbeat monitors (cron jobs, workers...). CSRF exempt.
Route::match(['get', 'post', 'head'], '/heartbeat/{token}', HeartbeatController::class)
    ->middleware('throttle:60,1')
    ->name('heartbeat');
