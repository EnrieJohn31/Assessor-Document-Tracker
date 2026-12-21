<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\ProfileUpdateRequest;
use App\Modules\Identity\StaffAudit;
use App\Modules\Identity\StaffSessions;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    /**
     * Show the user's profile settings page.
     */
    public function edit(Request $request): Response
    {
        return Inertia::render('settings/profile', [
            'mustVerifyEmail' => $request->user() instanceof MustVerifyEmail,
            'status' => $request->session()->get('status'),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $user = $request->user();
        $changed = DB::transaction(function () use ($request, $user): bool {
            $current = $user->newQuery()->lockForUpdate()->findOrFail($user->id);
            abort_unless($current->canSignIn() && $current->access_version === $user->access_version, 403);
            $previous = $current->only(['name', 'email']);
            $current->fill($request->validated());

            if (! $current->isDirty()) {
                return false;
            }
            if ($current->isDirty('email')) {
                $current->email_verified_at = null;
            }

            StaffSessions::revoke($current, $request->session()->getId());
            StaffAudit::record('staff.profile_changed', $current, $current, [
                'before' => $previous,
                'after' => $current->only(['name', 'email']),
            ]);

            return true;
        });

        if ($changed) {
            $user->refresh();
            $request->session()->put(StaffSessions::VERSION, $user->access_version);
            $request->session()->regenerate(true);
        }

        return to_route('profile.edit');
    }
}
