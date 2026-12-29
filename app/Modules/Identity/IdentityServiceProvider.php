<?php

namespace App\Modules\Identity;

use App\Models\User;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class IdentityServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Gate::policy(User::class, StaffPolicy::class);
        Gate::define(AdministratorAction::ABILITY, fn (User $user): bool => $user->canSignIn() && $user->role === StaffRole::SystemAdmin);
        $this->loadRoutesFrom(__DIR__.'/routes.php');

        Event::listen(Login::class, function (Login $event): void {
            if ($event->guard !== 'web' || ! $event->user instanceof User || ! request()->hasSession()) {
                return;
            }

            $session = request()->session();
            $version = $session->pull(StaffSessions::PENDING_VERSION);
            $session->put(StaffSessions::VERSION, $version);
            if ($version === $event->user->access_version) {
                User::query()->whereKey($event->user->id)->where('access_version', $version)
                    ->update(['last_login_at' => now()]);
            }
        });
    }
}
