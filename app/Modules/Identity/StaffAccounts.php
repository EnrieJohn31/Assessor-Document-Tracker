<?php

namespace App\Modules\Identity;

use App\Models\User;
use App\Modules\Directory\Models\Office;
use App\Modules\Directory\Models\Section;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class StaffAccounts
{
    /** @return array{User, string} */
    public function create(array $data, ?User $actor = null): array
    {
        return DB::transaction(function () use ($data, $actor): array {
            if ($actor) {
                $actor = $this->lockActor($actor);
                Gate::forUser($actor)->authorize('create', User::class);
            }

            $assignment = $this->assignment($data, $actor);
            $this->ensureRoleAvailable($assignment);

            $password = Str::password(24);
            $user = new User([
                'username' => $data['username'],
                'name' => $data['name'],
                'email' => $data['email'] ?? null,
                'password' => $password,
            ]);
            $user->forceFill([...$assignment, 'must_change_password' => true])->save();

            StaffAudit::record('staff.created', $user, $actor, ['after' => $this->profile($user)]);

            return [$user, $password];
        }, 3);
    }

    public function update(User $actor, User $target, array $data): void
    {
        $this->change($actor, $target, function (User $actor, User $target) use ($data): void {
            $before = $this->profile($target);
            $assignment = $this->assignment($data, $actor);
            $this->ensureRoleAvailable($assignment, $target);
            $target->forceFill([
                ...$assignment,
                'name' => $data['name'],
                'email' => $data['email'] ?? null,
            ]);

            if ($target->isDirty()) {
                if ($target->isDirty('email')) {
                    $target->email_verified_at = null;
                }
                StaffSessions::revoke($target);
                StaffAudit::record('staff.updated', $target, $actor, ['before' => $before, 'after' => $this->profile($target)]);
            }
        });
    }

    public function resetPassword(User $actor, User $target): string
    {
        return $this->change($actor, $target, function (User $actor, User $target): string {
            $password = Str::password(24);
            $target->forceFill(['password' => $password, 'must_change_password' => true]);
            StaffSessions::revoke($target);
            StaffAudit::record('staff.password_reset', $target, $actor);

            return $password;
        });
    }

    public function setActive(User $actor, User $target, bool $active): void
    {
        $this->change($actor, $target, function (User $actor, User $target) use ($active): void {
            if ($target->is_active === $active) {
                return;
            }

            $target->is_active = $active;
            StaffSessions::revoke($target);
            StaffAudit::record($active ? 'staff.reactivated' : 'staff.suspended', $target, $actor);
        });
    }

    public function unlock(User $actor, User $target): void
    {
        $this->change($actor, $target, function (User $actor, User $target): void {
            if ($target->failed_attempts === 0 && $target->locked_until === null) {
                return;
            }

            $target->forceFill(['failed_attempts' => 0, 'locked_until' => null])->save();
            StaffAudit::record('staff.unlocked', $target, $actor);
        });
    }

    private function change(User $actor, User $target, callable $callback): mixed
    {
        return DB::transaction(function () use ($actor, $target, $callback): mixed {
            $lockedActor = $this->lockActor($actor);
            $lockedTarget = $target->newQuery()->lockForUpdate()->findOrFail($target->id);
            Gate::forUser($lockedActor)->authorize('update', $lockedTarget);

            return $callback($lockedActor, $lockedTarget);
        }, 3);
    }

    private function lockActor(User $actor): User
    {
        $locked = $actor->newQuery()->lockForUpdate()->findOrFail($actor->id);
        abort_unless($locked->access_version === $actor->access_version, 403);

        return $locked;
    }

    private function assignment(array $data, ?User $actor): array
    {
        $role = StaffRole::from($data['role']);
        $officeId = $data['office_id'] ?? null;
        $sectionId = $data['section_id'] ?? null;

        if ($actor?->role === StaffRole::OfficeAdmin) {
            abort_unless($role === StaffRole::Staff && $actor->office_id === $officeId, 403);
        }

        if ($role === StaffRole::SystemAdmin) {
            abort_if($actor !== null, 403);

            return ['role' => $role, 'office_id' => null, 'section_id' => null];
        }

        if (! Office::query()->active()->lockForUpdate()->find($officeId)) {
            throw ValidationException::withMessages(['office_id' => 'Choose an active office.']);
        }

        if ($sectionId !== null && ! Section::query()->active()->where('office_id', $officeId)->whereKey($sectionId)->exists()) {
            throw ValidationException::withMessages(['section_id' => 'Choose an active section in the selected office.']);
        }

        return ['role' => $role, 'office_id' => $officeId, 'section_id' => $sectionId];
    }

    private function ensureRoleAvailable(array $assignment, ?User $target = null): void
    {
        $role = $assignment['role'];
        if ($role === StaffRole::Staff) {
            return;
        }

        $occupied = User::query()->where('role', $role->value)
            ->when($role === StaffRole::OfficeAdmin, fn ($query) => $query->where('office_id', $assignment['office_id']))
            ->when($target, fn ($query) => $query->whereKeyNot($target->id))
            ->exists();

        if ($occupied) {
            throw ValidationException::withMessages([
                'role' => $role === StaffRole::SystemAdmin
                    ? 'A System Admin account already exists.'
                    : 'This office already has an Office Admin.',
            ]);
        }
    }

    private function profile(User $user): array
    {
        return [
            'username' => $user->username,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role->value,
            'office_id' => $user->office_id,
            'section_id' => $user->section_id,
        ];
    }
}
