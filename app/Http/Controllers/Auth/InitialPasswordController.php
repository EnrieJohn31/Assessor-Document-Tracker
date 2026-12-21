<?php

namespace App\Http\Controllers\Auth;

use App\Concerns\PasswordValidationRules;
use App\Http\Controllers\Controller;
use App\Modules\Identity\StaffAudit;
use App\Modules\Identity\StaffSessions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class InitialPasswordController extends Controller
{
    use PasswordValidationRules;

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
            'password' => $this->passwordRules(),
        ]);

        $previousSession = $request->session()->getId();

        DB::transaction(function () use ($user, $validated, $previousSession): void {
            $currentUser = $user->newQuery()->lockForUpdate()->findOrFail($user->id);

            abort_unless($currentUser->canSignIn() && $currentUser->access_version === $user->access_version && $currentUser->must_change_password, 403);

            if (Hash::check($validated['password'], $currentUser->password)) {
                throw ValidationException::withMessages([
                    'password' => 'Choose a password different from your temporary password.',
                ]);
            }

            $currentUser->forceFill([
                'password' => $validated['password'],
                'must_change_password' => false,
            ]);
            StaffSessions::revoke($currentUser, $previousSession);
            StaffAudit::record('staff.initial_password_changed', $currentUser, $currentUser);
        });

        $user->refresh();
        $request->session()->put(StaffSessions::VERSION, $user->access_version);
        $request->session()->regenerate(true);

        return redirect()->intended(route('dashboard'));
    }
}
