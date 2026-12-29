<?php

use App\Modules\Audit\AuditServiceProvider;
use App\Modules\Directory\DirectoryServiceProvider;
use App\Modules\Documents\DocumentsServiceProvider;
use App\Modules\Identity\IdentityServiceProvider;
use App\Modules\Routing\RoutingServiceProvider;
use App\Providers\AppServiceProvider;
use App\Providers\FortifyServiceProvider;

return [
    AppServiceProvider::class,
    FortifyServiceProvider::class,
    DirectoryServiceProvider::class,
    IdentityServiceProvider::class,
    DocumentsServiceProvider::class,
    RoutingServiceProvider::class,
    AuditServiceProvider::class,
];
