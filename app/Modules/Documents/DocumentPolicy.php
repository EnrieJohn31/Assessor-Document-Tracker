<?php

namespace App\Modules\Documents;

use App\Models\User;
use App\Modules\Identity\StaffRole;
use App\Modules\Routing\Transfer;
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
                || $user->office_id === $document->holding_office_id
                || $this->sentTo($user->office_id)->where('document_id', $document->id)->exists());
    }

    /** Staff in the holding office may correct an unfinished record while the paper is with them. */
    public function correct(User $user, Document $document): bool
    {
        return $this->view($user, $document)
            && $document->completed_at === null
            && $document->custody_status === 'on_hand'
            && ($user->role === StaffRole::SystemAdmin || $user->office_id === $document->holding_office_id);
    }

    /** Only the holding office decides who works on the paper. */
    public function assign(User $user, Document $document): bool
    {
        return $this->correct($user, $document) && $user->office_id === $document->holding_office_id;
    }

    public function adjustDueDate(User $user, Document $document): bool
    {
        return $this->correct($user, $document)
            && in_array($user->role, [StaffRole::SystemAdmin, StaffRole::OfficeAdmin], true);
    }

    /** @return Builder<Document> */
    public function visibleTo(User $user): Builder
    {
        return $user->role === StaffRole::SystemAdmin ? Document::query() : $this->visibleToOffice($user->office_id);
    }

    /**
     * Documents the office logged, has, or was sent.
     *
     * @return Builder<Document>
     */
    public function visibleToOffice(?int $officeId): Builder
    {
        return Document::query()->where(fn (Builder $office) => $office
            ->where('origin_office_id', $officeId)
            ->orWhere('holding_office_id', $officeId)
            ->orWhereIn('id', $this->sentTo($officeId)->select('document_id')));
    }

    /**
     * Transfers that let an office see a document: those on their way to it, received by it, or returned by it.
     * A recalled transfer gives no lasting access.
     *
     * @return Builder<Transfer>
     */
    private function sentTo(?int $officeId): Builder
    {
        return Transfer::query()->where('to_office_id', $officeId)->where('status', '!=', Transfer::RECALLED);
    }
}
