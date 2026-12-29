<?php

namespace App\Modules\Documents;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/** Passes a document to a colleague. The office keeps custody, so this creates no transfer. */
class AssignDocument
{
    /** @return Builder<User> */
    public static function choices(Document $document): Builder
    {
        return User::query()->where('is_active', true)->where('office_id', $document->holding_office_id)
            ->when($document->assigned_to, fn (Builder $query) => $query->whereKeyNot($document->assigned_to));
    }

    public function execute(User $staff, Document $document, array $input): void
    {
        DB::transaction(function () use ($staff, $document, $input): void {
            $actor = $staff->newQuery()->lockForUpdate()->findOrFail($staff->id);
            abort_unless($actor->access_version === $staff->access_version, 403);
            $current = Document::query()->lockForUpdate()->findOrFail($document->id);
            Gate::forUser($actor)->authorize('assign', $current);
            $current->checkVersion((int) $input['version']);

            $person = self::choices($current)->find((int) $input['assigned_to']);
            if (! $person) {
                throw ValidationException::withMessages(['assigned_to' => 'Choose another active staff member in your office.']);
            }
            $note = $input['note'] ?? null;
            if ($current->assigned_to !== null && $note === null) {
                throw ValidationException::withMessages(['note' => 'Explain why you are passing this on.']);
            }

            $before = $current->assignee?->name;
            $current->forceFill(['assigned_to' => $person->id, 'version' => $current->version + 1])->save();
            DocumentHistory::record($current, $actor, $actor->office_id, 'assigned', [
                'before' => ['assigned_to' => $before],
                'after' => ['assigned_to' => $person->name],
                'note' => $note,
            ]);
        }, 3);
    }
}
