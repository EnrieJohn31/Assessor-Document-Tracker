<?php

use App\Modules\Directory\Http\ManageDirectoryController;
use App\Modules\Directory\Http\OfficeDirectoryController;
use App\Modules\Identity\AdministratorAction;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth'])->prefix('directory')->name('directory.')->group(function (): void {
    Route::get('/', OfficeDirectoryController::class)->name('index');

    Route::middleware('can:'.AdministratorAction::ABILITY)->group(function (): void {
        Route::get('/manage', [ManageDirectoryController::class, 'index'])->name('manage');
        Route::post('/offices', [ManageDirectoryController::class, 'storeOffice'])->name('offices.store');
        Route::patch('/offices/{office}', [ManageDirectoryController::class, 'updateOffice'])->whereNumber('office')->name('offices.update');
        Route::post('/offices/{office}/sections', [ManageDirectoryController::class, 'storeSection'])->whereNumber('office')->name('sections.store');
        Route::patch('/sections/{section}', [ManageDirectoryController::class, 'updateSection'])->whereNumber('section')->name('sections.update');
    });
});
