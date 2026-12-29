<?php

use App\Http\Controllers\Auth\InitialPasswordController;
use App\Modules\Dashboard\DashboardController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => to_route(Auth::check() ? 'dashboard' : 'login'))->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');
    Route::inertia('documentation', 'documentation')->name('documentation');
    Route::inertia('about', 'about')->name('about');
});

Route::middleware('auth')->group(function () {
    Route::get('first-password', [InitialPasswordController::class, 'edit'])->name('password.initial.edit');
    Route::put('first-password', [InitialPasswordController::class, 'update'])
        ->middleware('throttle:6,1')
        ->name('password.initial.update');
});

require __DIR__.'/settings.php';
