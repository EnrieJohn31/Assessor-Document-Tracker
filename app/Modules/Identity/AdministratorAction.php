<?php

namespace App\Modules\Identity;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class AdministratorAction
{
    public const ABILITY = 'administer-tracker';

    /** Run a configuration change after rechecking the System Admin's access inside the transaction. */
    public static function run(User $actor, callable $callback): mixed
    {
        return DB::transaction(function () use ($actor, $callback): mixed {
            $locked = $actor->newQuery()->lockForUpdate()->findOrFail($actor->id);
            abort_unless($locked->access_version === $actor->access_version, 403);
            Gate::forUser($locked)->authorize(self::ABILITY);

            return $callback($locked);
        }, 3);
    }
}
