<?php

namespace App\Modules\Identity;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class StaffPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->canSignIn()
            && in_array($actor->role, [StaffRole::SystemAdmin, StaffRole::OfficeAdmin], true);
    }

    public function create(User $actor): bool
    {
        return $this->viewAny($actor);
    }

    public function update(User $actor, User $target): bool
    {
        if (! $this->viewAny($actor) || $actor->is($target) || $target->role === StaffRole::SystemAdmin) {
            return false;
        }

        return $actor->role === StaffRole::SystemAdmin
            || ($target->role === StaffRole::Staff && $actor->office_id === $target->office_id);
    }

    /** @return Builder<User> */
    public function visibleAccounts(User $actor): Builder
    {
        return User::query()->when($actor->role === StaffRole::OfficeAdmin, fn (Builder $query) => $query
            ->where('office_id', $actor->office_id)
            ->where('role', StaffRole::Staff->value));
    }
}
