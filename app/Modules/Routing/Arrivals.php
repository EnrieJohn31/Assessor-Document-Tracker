<?php

namespace App\Modules\Routing;

use App\Modules\Documents\Document;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/** Tells an office who sent or returned its documents, and why. */
class Arrivals
{
    /**
     * The latest handoff that brought each document to the office, or is bringing it there now.
     *
     * @param  Collection<int, Document>  $documents
     * @return array<int, array{kind: string, name: string, at: string, detail: ?string}> keyed by document ID
     */
    public static function at(int $officeId, Collection $documents): array
    {
        $transfers = Transfer::query()->with(['fromOffice:id,name', 'toOffice:id,name'])
            ->whereIn('document_id', $documents->modelKeys())
            ->where(fn (Builder $query) => $query
                ->where(fn (Builder $sent) => $sent->where('to_office_id', $officeId)
                    ->whereIn('status', [Transfer::IN_TRANSIT, Transfer::RECEIVED]))
                ->orWhere(fn (Builder $back) => $back->where('from_office_id', $officeId)
                    ->whereIn('status', [Transfer::RETURN_PENDING, Transfer::RETURNED])))
            // An unresolved transfer is still on its way, so it is the latest.
            ->orderByRaw('CASE WHEN resolved_at IS NULL THEN 0 ELSE 1 END')
            ->orderByDesc('resolved_at')->orderByDesc('id')
            ->get()->unique('document_id');
        $reasons = DB::table('transfer_reasons')->whereIn('transfer_id', $transfers->modelKeys())
            ->orderBy('id')->get(['transfer_id', 'reason'])->groupBy('transfer_id');

        $arrivals = [];
        foreach ($transfers as $transfer) {
            $returned = in_array($transfer->status, [Transfer::RETURN_PENDING, Transfer::RETURNED], true);
            $why = $returned
                ? [$reasons->get($transfer->id)?->implode('reason', ', '), $transfer->return_note]
                : [$transfer->note];
            [$kind, $time] = match (true) {
                $returned => ['returned', $transfer->returned_at],
                $transfer->status === Transfer::RECEIVED => ['received', $transfer->resolved_at],
                default => ['sent', $transfer->sent_at],
            };

            $arrivals[$transfer->document_id] = [
                'kind' => $kind,
                'name' => ($returned ? $transfer->toOffice : $transfer->fromOffice)->name,
                'at' => CarbonImmutable::parse($time, 'UTC')->toIso8601String(),
                'detail' => implode('. ', array_filter($why)) ?: null,
            ];
        }

        return $arrivals;
    }
}
