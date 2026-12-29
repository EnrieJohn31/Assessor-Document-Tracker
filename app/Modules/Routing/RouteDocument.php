<?php

namespace App\Modules\Routing;

use App\Models\User;
use App\Modules\Directory\Models\Office;
use App\Modules\Documents\Document;
use App\Modules\Documents\DocumentHistory;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Every custody change goes through here, so the document, its transfer and its history are saved together or not at all. */
class RouteDocument
{
    public function execute(User $staff, Document $document, string $action, array $input): void
    {
        DB::transaction(function () use ($staff, $document, $action, $input): void {
            $actor = $staff->newQuery()->lockForUpdate()->findOrFail($staff->id);
            abort_unless($actor->access_version === $staff->access_version, 403);

            // Locking the document serializes competing actions. The loser then fails the version check.
            $current = Document::query()->lockForUpdate()->findOrFail($document->id);
            $current->checkVersion((int) $input['version']);
            $transfer = RoutingState::transfer($current);
            abort_unless(in_array($action, RoutingState::actions($actor, $current, $transfer), true), 403);

            [$event, $details] = match ($action) {
                'forward' => $this->forward($actor, $current, $input),
                'receive' => $this->receive($actor, $current, $transfer),
                'recall' => $this->takeBack($actor, $current, $transfer, Transfer::RECALLED, 'recalled'),
                'return' => $this->return($actor, $current, $transfer, $input),
                'acknowledge' => $this->takeBack($actor, $current, $transfer, Transfer::RETURNED, 'return_confirmed'),
                'complete' => $this->complete($current, $input),
            };

            $current->version++;
            $current->save();
            DocumentHistory::record($current, $actor, $actor->office_id, $event, $details);
        }, 3);
    }

    private function forward(User $actor, Document $document, array $input): array
    {
        $destination = Office::query()->active()->whereKeyNot($document->holding_office_id)
            ->sharedLock()->find((int) $input['office_id']);
        if (! $destination) {
            throw ValidationException::withMessages(['office_id' => 'Choose another active office.']);
        }

        $transfer = new Transfer;
        $transfer->forceFill([
            'document_id' => $document->id,
            'from_office_id' => $document->holding_office_id,
            'to_office_id' => $destination->id,
            'status' => Transfer::IN_TRANSIT,
            'note' => $input['note'] ?? null,
            'sent_by' => $actor->id,
            'sent_at' => now(),
        ])->save();

        return ['forwarded', [
            'transfer_id' => $transfer->id,
            'to' => $destination->name,
            'note' => $input['note'] ?? null,
            'before' => $this->release($document, 'in_transit'),
        ]];
    }

    private function receive(User $actor, Document $document, Transfer $transfer): array
    {
        $this->resolve($actor, $transfer, Transfer::RECEIVED);
        $document->forceFill(['custody_status' => 'on_hand', 'holding_office_id' => $transfer->to_office_id]);

        return ['received', ['transfer_id' => $transfer->id, 'from' => $transfer->fromOffice->name]];
    }

    /** The sender has the paper again, after a recall or a return. */
    private function takeBack(User $actor, Document $document, Transfer $transfer, string $status, string $event): array
    {
        $this->resolve($actor, $transfer, $status);
        $document->forceFill(['custody_status' => 'on_hand', 'holding_office_id' => $transfer->from_office_id]);

        return [$event, ['transfer_id' => $transfer->id, 'from' => $transfer->toOffice->name]];
    }

    /**
     * An office can return a document instead of receiving it, or later, when it finds a problem while working on it.
     * In the second case it stays responsible until the sender confirms.
     */
    private function return(User $actor, Document $document, Transfer $transfer, array $input): array
    {
        if (! Office::query()->active()->sharedLock()->find($transfer->from_office_id)) {
            throw ValidationException::withMessages([
                'version' => 'The office that sent this is no longer active. Reload the page and forward the document instead.',
            ]);
        }

        $ids = array_map(intval(...), $input['reasons']);
        $reasons = RoutingState::reasonsFor($actor->office_id)->whereIn('id', $ids)->orderBy('name')->pluck('name', 'id');
        if ($reasons->count() !== count($ids)) {
            throw ValidationException::withMessages(['reasons' => 'The checklist has changed. Reload the page and choose again.']);
        }

        $transfer->forceFill([
            'status' => Transfer::RETURN_PENDING,
            'returned_by' => $actor->id,
            'returned_at' => now(),
            'return_note' => $input['note'] ?? null,
            // A late return reopens the transfer. The document history keeps who received it and when.
            'resolved_by' => null,
            'resolved_at' => null,
        ])->save();
        DB::table('transfer_reasons')->insert($reasons->map(fn (string $reason, int $id): array => [
            'transfer_id' => $transfer->id,
            'return_reason_id' => $id,
            'reason' => $reason,
        ])->values()->all());

        return ['returned', [
            'transfer_id' => $transfer->id,
            'to' => $transfer->fromOffice->name,
            'reasons' => $reasons->values()->all(),
            'note' => $input['note'] ?? null,
            'before' => $this->release($document, 'return_pending'),
        ]];
    }

    /** The section and assignee belong to the office letting go of the paper. History keeps who had the document. */
    private function release(Document $document, string $status): array
    {
        $before = array_filter(['section' => $document->section?->name, 'assigned_to' => $document->assignee?->name]);
        $document->forceFill(['custody_status' => $status, 'section_id' => null, 'assigned_to' => null]);

        return $before;
    }

    private function complete(Document $document, array $input): array
    {
        $document->forceFill([
            'custody_status' => 'completed',
            'final_outcome' => $input['outcome'],
            'completed_at' => now(),
        ]);

        return ['completed', ['outcome' => $input['outcome'], 'note' => $input['note'] ?? null]];
    }

    private function resolve(User $actor, Transfer $transfer, string $status): void
    {
        $transfer->forceFill(['status' => $status, 'resolved_by' => $actor->id, 'resolved_at' => now()])->save();
    }
}
