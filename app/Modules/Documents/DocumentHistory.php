<?php

namespace App\Modules\Documents;

use App\Models\User;
use App\Modules\Audit\AdminAudit;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class DocumentHistory
{
    public static function record(Document $document, User $actor, int $officeId, string $action, array $details): void
    {
        $now = now();
        DB::table('document_events')->insert([
            'document_id' => $document->id,
            'actor_id' => $actor->id,
            'office_id' => $officeId,
            'action' => $action,
            'details' => json_encode($details, JSON_THROW_ON_ERROR),
            'occurred_at' => $now,
            'created_at' => $now,
        ]);
    }

    /**
     * The note on each document's latest assignment, unless that person wrote it.
     *
     * @param  list<int>  $documentIds
     * @return array<int, array{kind: string, name: string, at: string, detail: string}> keyed by document ID
     */
    public static function assignmentNotes(array $documentIds, User $exceptBy): array
    {
        return DB::table('document_events')->join('users', 'document_events.actor_id', '=', 'users.id')
            ->whereIn('document_id', $documentIds)->where('action', 'assigned')
            ->orderByDesc('document_events.id')
            ->get(['document_id', 'actor_id', 'users.name', 'details', 'occurred_at'])
            ->unique('document_id')->where('actor_id', '!=', $exceptBy->id)
            ->mapWithKeys(fn (object $event): array => [$event->document_id => [
                'kind' => 'assigned',
                'name' => $event->name,
                'at' => CarbonImmutable::parse($event->occurred_at, 'UTC')->toIso8601String(),
                'detail' => json_decode($event->details, true, flags: JSON_THROW_ON_ERROR)['note'] ?? null,
            ]])->whereNotNull('detail')->all();
    }

    /** Newest first. */
    public static function for(Document $document): Collection
    {
        return DB::table('document_events')->join('users', 'document_events.actor_id', '=', 'users.id')
            ->join('offices', 'document_events.office_id', '=', 'offices.id')
            ->where('document_events.document_id', $document->id)
            ->orderByDesc('occurred_at')->orderByDesc('document_events.id')
            ->get(['document_events.id', 'action', 'occurred_at', 'details', 'users.name as actor', 'offices.name as office'])
            ->map(function (object $event): array {
                $details = json_decode($event->details, true, flags: JSON_THROW_ON_ERROR);

                return [
                    'id' => $event->id,
                    'action' => $event->action,
                    'actor' => $event->actor,
                    'office' => $event->office,
                    'changes' => AdminAudit::changes($details),
                    'to' => $details['to'] ?? null,
                    'from' => $details['from'] ?? null,
                    'outcome' => $details['outcome'] ?? null,
                    'reasons' => $details['reasons'] ?? [],
                    'reason' => $details['reason'] ?? null,
                    'note' => $details['note'] ?? null,
                    'occurred_at' => CarbonImmutable::parse($event->occurred_at, 'UTC')->toIso8601String(),
                ];
            });
    }
}
