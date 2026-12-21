<?php

use App\Modules\Documents\DocumentRegisterController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth'])->name('documents.')->group(function (): void {
    Route::get('/documents', [DocumentRegisterController::class, 'index'])->name('index');
    Route::get('/documents/create', [DocumentRegisterController::class, 'create'])->name('create');
    Route::get('/documents/deadline-preview', [DocumentRegisterController::class, 'preview'])->name('preview');
    Route::post('/documents', [DocumentRegisterController::class, 'store'])->name('store');
    Route::get('/documents/{document}', [DocumentRegisterController::class, 'show'])->whereNumber('document')->name('show');
    Route::get('/documents/{document}/label', [DocumentRegisterController::class, 'label'])->whereNumber('document')->name('label');
    Route::get('/q/{token}', [DocumentRegisterController::class, 'scan'])->where('token', '[a-f0-9]{48}')->name('scan');
});
