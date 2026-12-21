<?php

use App\Modules\Identity\StaffAccountController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth'])->prefix('staff')->name('staff.')->group(function (): void {
    Route::get('/', [StaffAccountController::class, 'index'])->name('index');
    Route::get('/create', [StaffAccountController::class, 'create'])->name('create');
    Route::post('/', [StaffAccountController::class, 'store'])->name('store');
    Route::get('/{staff}/edit', [StaffAccountController::class, 'edit'])->name('edit');
    Route::patch('/{staff}', [StaffAccountController::class, 'update'])->name('update');
    Route::post('/{staff}/reset-password', [StaffAccountController::class, 'reset'])->name('reset');
    Route::patch('/{staff}/status', [StaffAccountController::class, 'status'])->name('status');
    Route::post('/{staff}/unlock', [StaffAccountController::class, 'unlock'])->name('unlock');
});
