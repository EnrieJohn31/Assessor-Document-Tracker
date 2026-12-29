<?php

namespace App\Modules\Audit;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class AdminAudit
{
    public static function record(string $action, ?User $actor, array $details = [], ?User $subject = null, ?string $target = null): void
    {
        DB::table('admin_audit_logs')->insert([
            'actor_id' => $actor?->id,
            'actor_office_id' => $actor?->office_id,
            'subject_id' => $subject?->id,
            'target' => $target,
            'action' => $action,
            'details' => json_encode($details, JSON_THROW_ON_ERROR),
            'created_at' => now(),
        ]);
    }

    /** Entries with the names they refer to, newest first. */
    public static function entries(): Builder
    {
        return DB::table('admin_audit_logs as log')
            ->leftJoin('users as actor', 'log.actor_id', '=', 'actor.id')
            ->leftJoin('users as subject', 'log.subject_id', '=', 'subject.id')
            ->leftJoin('offices as actor_office', 'log.actor_office_id', '=', 'actor_office.id')
            ->orderByDesc('log.id')
            ->select([
                'log.id', 'log.action', 'log.target', 'log.details', 'log.created_at',
                'actor.name as actor', 'actor_office.name as actor_office',
                'subject.name as subject', 'subject.username as subject_username',
            ]);
    }

    /** @return array{id: int, action: string, actor: ?string, target: ?string, occurred_at: string} */
    public static function describe(object $entry): array
    {
        return [
            'id' => $entry->id,
            'action' => $entry->action,
            'actor' => $entry->actor,
            'target' => $entry->subject ? "{$entry->subject} ({$entry->subject_username})" : $entry->target,
            'occurred_at' => CarbonImmutable::parse($entry->created_at, 'UTC')->toIso8601String(),
        ];
    }

    public static function latest(int $limit): array
    {
        return self::entries()->limit($limit)->get()->map(self::describe(...))->all();
    }

    /**
     * List the fields that differ between the recorded before and after values.
     *
     * @return list<array{field: string, before: mixed, after: mixed}>
     */
    public static function changes(array $details): array
    {
        $before = $details['before'] ?? [];
        $after = $details['after'] ?? [];
        $changes = [];
        foreach (array_keys($before + $after) as $field) {
            $old = $before[$field] ?? null;
            $new = $after[$field] ?? null;
            if ($old !== $new) {
                $changes[] = ['field' => $field, 'before' => $old, 'after' => $new];
            }
        }

        return $changes;
    }
}
