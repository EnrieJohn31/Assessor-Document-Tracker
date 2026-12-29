<?php

use App\Modules\Audit\AuditLogController;
use App\Modules\Identity\AdministratorAction;
use Illuminate\Support\Facades\Route;

Route::get('/audit', AuditLogController::class)
    ->middleware(['web', 'auth', 'can:'.AdministratorAction::ABILITY])
    ->name('audit.index');
