<?php

namespace App\Modules\Identity;

use App\Models\User;
use Illuminate\Support\Facades\DB;

class StaffSessions
{
    public const VERSION = 'staff_access_version';

    public const PENDING_VERSION = 'staff_pending_access_version';

    public static function revoke(User $user, ?string $except = null): void
    {
        // The version check also rejects old sessions that an in-flight request saves again.
        $user->access_version++;
        $user->remember_token = null;
        $user->save();

        if (config('session.driver') === 'database') {
            DB::connection(config('session.connection'))->table(config('session.table'))
                ->where('user_id', $user->id)
                ->when($except !== null, fn ($query) => $query->where('id', '!=', $except))
                ->delete();
        }
    }
}
