<?php

use App\Modules\Directory\Http\OfficeDirectoryController;
use Illuminate\Support\Facades\Route;

Route::get('/directory', OfficeDirectoryController::class)
    ->middleware(['web', 'auth'])
    ->name('directory.index');
