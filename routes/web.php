<?php

use App\Http\Controllers\AdmissionController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PatientController;
use App\Http\Controllers\SessionController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome');
})->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard/data', [DashboardController::class, 'data'])->name('dashboard.data');

    Route::resource('patients', PatientController::class)->except(['show', 'create', 'edit']);

    Route::get('/admission', [AdmissionController::class, 'index'])->name('admission');
    Route::post('/admission/start-session', [AdmissionController::class, 'startSession'])->name('admission.start-session');

    Route::get('/sessions', [SessionController::class, 'index'])->name('sessions');
    Route::get('/sessions/{session}', [SessionController::class, 'show'])->name('sessions.show');
    Route::post('/sessions/{session}/end', [SessionController::class, 'endSession'])->name('sessions.end');
});

require __DIR__ . '/settings.php';
require __DIR__ . '/auth.php';
