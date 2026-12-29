<?php

use App\Modules\Documents\DocumentAmendmentController;
use App\Modules\Documents\DocumentRegisterController;
use App\Modules\Documents\RegisterSettingsController;
use App\Modules\Identity\AdministratorAction;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth'])->name('documents.')->group(function (): void {
    Route::get('/documents', [DocumentRegisterController::class, 'index'])->name('index');
    Route::get('/documents/create', [DocumentRegisterController::class, 'create'])->name('create');
    Route::get('/documents/deadline-preview', [DocumentRegisterController::class, 'preview'])->name('preview');
    Route::post('/documents', [DocumentRegisterController::class, 'store'])->name('store');
    Route::get('/documents/{document}', [DocumentRegisterController::class, 'show'])->whereNumber('document')->name('show');
    Route::get('/documents/{document}/correct', [DocumentAmendmentController::class, 'edit'])->whereNumber('document')->name('edit');
    Route::patch('/documents/{document}', [DocumentAmendmentController::class, 'update'])->whereNumber('document')->name('update');
    Route::patch('/documents/{document}/due-date', [DocumentAmendmentController::class, 'dueDate'])->whereNumber('document')->name('deadline');
    Route::patch('/documents/{document}/assignment', [DocumentAmendmentController::class, 'assign'])->whereNumber('document')->name('assign');
    Route::get('/documents/{document}/label', [DocumentRegisterController::class, 'label'])->whereNumber('document')->name('label');
    Route::get('/q/{token}', [DocumentRegisterController::class, 'scan'])->where('token', '[a-f0-9]{48}')->name('scan');
});

Route::middleware(['web', 'auth', 'can:'.AdministratorAction::ABILITY])
    ->prefix('configuration')->name('configuration.')->group(function (): void {
        Route::get('/', [RegisterSettingsController::class, 'index'])->name('index');
        Route::post('/document-types', [RegisterSettingsController::class, 'storeType'])->name('types.store');
        Route::patch('/document-types/{type}', [RegisterSettingsController::class, 'updateType'])->whereNumber('type')->name('types.update');
        Route::post('/processing-categories', [RegisterSettingsController::class, 'storeCategory'])->name('categories.store');
        Route::patch('/processing-categories/{category}', [RegisterSettingsController::class, 'updateCategory'])->whereNumber('category')->name('categories.update');
        Route::post('/return-reasons', [RegisterSettingsController::class, 'storeReason'])->name('reasons.store');
        Route::patch('/return-reasons/{reason}', [RegisterSettingsController::class, 'updateReason'])->whereNumber('reason')->name('reasons.update');
        Route::post('/holidays', [RegisterSettingsController::class, 'storeHoliday'])->name('holidays.store');
        Route::delete('/holidays/{date}', [RegisterSettingsController::class, 'destroyHoliday'])->where('date', '\d{4}-\d{2}-\d{2}')->name('holidays.destroy');
    });
