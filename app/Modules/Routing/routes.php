<?php

use App\Modules\Routing\RoutingController;
use App\Modules\Routing\RoutingState;
use Illuminate\Support\Facades\Route;

Route::post('/documents/{document}/routing/{action}', RoutingController::class)
    ->middleware(['web', 'auth'])
    ->whereNumber('document')->whereIn('action', RoutingState::ACTIONS)
    ->name('routing.store');
