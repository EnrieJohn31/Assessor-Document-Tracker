<?php

namespace App\Modules\Documents;

use App\Models\User;
use App\Modules\Identity\StaffRole;
use Illuminate\Database\Eloquent\Builder;

class DocumentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->canSignIn();
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function view(User $user, Document $document): bool
    {
        return $this->viewAny($user)
            && ($user->role === StaffRole::SystemAdmin || $user->office_id === $document->origin_office_id
                || $user->office_id === $document->holding_office_id);
    }

    /** @return Builder<Document> */
    public function visibleTo(User $user): Builder
    {
        return Document::query()->when($user->role !== StaffRole::SystemAdmin, fn (Builder $query) => $query
            ->where(fn (Builder $office) => $office
                ->where('origin_office_id', $user->office_id)
                ->orWhere('holding_office_id', $user->office_id)));
    }
}
