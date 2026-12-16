<?php

use App\Modules\Directory\DirectoryServiceProvider;
use App\Providers\AppServiceProvider;
use App\Providers\FortifyServiceProvider;

return [
    AppServiceProvider::class,
    FortifyServiceProvider::class,
    DirectoryServiceProvider::class,
];
