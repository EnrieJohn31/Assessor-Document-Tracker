<?php

namespace App\Modules\Identity;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class StaffAuthenticator
{
    public function authenticate(Request $request): ?User
    {
        // Fortify may call the callback twice on a successful login with two-factor enabled.
        $alreadyValidated = $request->attributes->get(self::class);
        if ($alreadyValidated instanceof User) {
            return $alreadyValidated;
        }

        $username = Str::lower($request->string('username')->trim()->value());
        $password = $request->string('password')->value();
        $request->session()->forget(StaffSessions::PENDING_VERSION);

        $user = DB::transaction(function () use ($username, $password): ?User {
            $user = User::query()->where('username', $username)->lockForUpdate()->first();
            if (! $user || ! $user->canSignIn() || $user->locked_until?->isFuture()) {
                return null;
            }

            if ($user->locked_until !== null) {
                $user->forceFill(['locked_until' => null, 'failed_attempts' => 0])->save();
                StaffAudit::record('staff.lock_expired', $user);
            }

            if (strlen($password) > 72 || str_contains($password, "\0") || ! Hash::check($password, $user->password)) {
                $user->failed_attempts++;
                if ($user->failed_attempts >= 5) {
                    $user->locked_until = now()->addMinutes(15);
                    StaffAudit::record('staff.locked', $user);
                }
                $user->save();

                return null;
            }

            $user->failed_attempts = 0;
            if (config('hashing.rehash_on_login', true) && Hash::needsRehash($user->password)) {
                $user->password = $password;
            }
            $user->save();

            return $user;
        }, 3);

        if ($user) {
            $request->attributes->set(self::class, $user);
            $request->session()->put(StaffSessions::PENDING_VERSION, $user->access_version);
        }

        return $user;
    }
}
