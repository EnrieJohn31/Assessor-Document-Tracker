<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class InitialPasswordController extends Controller
{
    public function edit(Request $request): Response|RedirectResponse
    {
        return $request->user()->must_change_password
            ? Inertia::render('auth/initial-password')
            : to_route('dashboard');
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        if (! $user->must_change_password) {
            return to_route('dashboard');
        }

        $validated = $request->validate([
            'password' => ['required', 'string', 'confirmed', 'max:72', Password::min(10)],
        ]);

        if (strlen($validated['password']) > 72 || str_contains($validated['password'], "\0")) {
            throw ValidationException::withMessages([
                'password' => 'Choose a password with fewer characters or use simpler characters.',
            ]);
        }

        $previousSession = $request->session()->getId();

        DB::transaction(function () use ($user, $validated, $previousSession): void {
            $currentUser = $user->newQuery()->lockForUpdate()->findOrFail($user->id);

            if (! $currentUser->must_change_password) {
                return;
            }

            if (Hash::check($validated['password'], $currentUser->password)) {
                throw ValidationException::withMessages([
                    'password' => 'Choose a password different from your temporary password.',
                ]);
            }

            $currentUser->forceFill([
                'password' => $validated['password'],
                'must_change_password' => false,
                'remember_token' => null,
            ])->save();

            if (config('session.driver') === 'database') {
                DB::connection(config('session.connection'))->table(config('session.table'))
                    ->where('user_id', $currentUser->id)
                    ->where('id', '!=', $previousSession)
                    ->delete();
            }
        });

        $user->refresh();
        $request->session()->regenerate(true);

        return to_route('dashboard');
    }
}
