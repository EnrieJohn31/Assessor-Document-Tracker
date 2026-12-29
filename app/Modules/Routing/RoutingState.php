<?php

namespace App\Modules\Routing;

use App\Models\User;
use App\Modules\Directory\Models\Office;
use App\Modules\Documents\Document;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class RoutingState
{
    public const ACTIONS = ['forward', 'receive', 'recall', 'return', 'acknowledge', 'complete'];

    /** The unresolved transfer or, for a document on hand, the one that brought it to the office holding it. */
    public static function transfer(Document $document): ?Transfer
    {
        if ($document->custody_status !== 'on_hand') {
            return $document->openTransfer;
        }

        // A returned transfer drops out, so the latest received one always belongs to the current holder.
        $arrival = Transfer::query()->where('document_id', $document->id)
            ->where('status', Transfer::RECEIVED)->latest('id')->first();

        return $arrival?->fromOffice->is_active ? $arrival : null;
    }

    /**
     * The routing steps this person may take now. Only the office responsible for the next step can act,
     * so the System Admin, who belongs to no office, can view documents but cannot route them.
     *
     * @return list<string>
     */
    public static function actions(User $user, Document $document, ?Transfer $transfer): array
    {
        $office = $user->office_id;
        if ($office === null || ! $user->canSignIn()) {
            return [];
        }

        return match ($document->custody_status) {
            'on_hand' => match (true) {
                $document->holding_office_id !== $office => [],
                $transfer !== null => ['forward', 'return', 'complete'],
                default => ['forward', 'complete'],
            },
            'in_transit' => match ($office) {
                $transfer?->to_office_id => ['receive', 'return'],
                $transfer?->from_office_id => ['recall'],
                default => [],
            },
            'return_pending' => $transfer?->from_office_id === $office ? ['acknowledge'] : [],
            default => [],
        };
    }

    /** Active checklist entries offered to an office: the common ones and its own. */
    public static function reasonsFor(int $officeId): Builder
    {
        return DB::table('return_reasons')->where('is_active', true)
            ->where(fn (Builder $query) => $query->whereNull('office_id')->orWhere('office_id', $officeId));
    }

    /** What the document page needs to describe custody and offer the next steps. */
    public static function panel(User $user, Document $document): array
    {
        $open = $document->openTransfer;
        $transfer = self::transfer($document);
        $actions = self::actions($user, $document, $transfer);

        return [
            'actions' => $actions,
            'offices' => in_array('forward', $actions, true)
                ? Office::query()->active()->whereKeyNot($user->office_id)->orderBy('name')->get(['id', 'code', 'name'])
                : [],
            'reasons' => in_array('return', $actions, true)
                ? self::reasonsFor($user->office_id)->orderBy('name')->get(['id', 'name'])
                : [],
            'return_to' => in_array('return', $actions, true) ? $transfer->fromOffice->name : null,
            'transfer' => $open ? [
                'status' => $open->status,
                'from' => $open->fromOffice->name,
                'to' => $open->toOffice->name,
                'sent_by' => $open->sender->name,
                'sent_at' => self::time($open->sent_at),
                'note' => $open->status === Transfer::RETURN_PENDING ? $open->return_note : $open->note,
                'reasons' => DB::table('transfer_reasons')->where('transfer_id', $open->id)->orderBy('id')->pluck('reason'),
            ] : null,
            'outcome' => $document->final_outcome,
            'completed_at' => $document->completed_at ? self::time($document->completed_at) : null,
        ];
    }

    private static function time(string $value): string
    {
        return CarbonImmutable::parse($value, 'UTC')->toIso8601String();
    }
}
