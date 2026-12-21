<?php

namespace App\Modules\Documents;

use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class DocumentsServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Gate::policy(Document::class, DocumentPolicy::class);
        $this->loadRoutesFrom(__DIR__.'/routes.php');
    }
}
