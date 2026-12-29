<?php

namespace App\Modules\Dashboard;

use App\Models\User;
use App\Modules\Directory\Models\Office;
use App\Modules\Documents\Document;
use App\Modules\Documents\DocumentHistory;
use App\Modules\Documents\DocumentQueues;
use App\Modules\Documents\WorkingDays;
use App\Modules\Identity\AccountsNeedingHelp;
use App\Modules\Identity\StaffRole;
use App\Modules\Routing\Arrivals;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * The dashboard for staff of one office. It has no per-office settings: each part comes from what the office
 * has, so sections, document types, and other offices appear only where they apply.
 */
class OfficeDashboard
{
    private const CARDS = ['to_receive', 'mine', 'on_hand', 'sent', 'overdue'];

    private const ROWS = 8;

    public function __construct(private DocumentQueues $queues, private AccountsNeedingHelp $accounts) {}

    public function for(User $staff): array
    {
        $leads = $staff->role === StaffRole::OfficeAdmin;

        return [
            'office' => $staff->office->name,
            'section' => $staff->section?->name,
            'counts' => array_map(fn (string $view): array => [
                'view' => $view,
                ...$this->queues->count($this->queues->list($staff, $view)),
            ], self::CARDS),
            'needs_action' => $this->needsAction($staff),
            'elsewhere' => $this->elsewhere($staff),
            'types' => $this->types($staff),
            'sections' => $this->sections($staff),
            'people' => $leads ? $this->people($staff) : null,
            'accounts' => $leads ? $this->accounts->summary($staff, 5) : null,
        ];
    }

    private function needsAction(User $staff): array
    {
        $list = $this->queues->list($staff, 'needs_action');
        $total = $list->clone()->count();
        $documents = $this->queues->mostPressingFirst($list, $staff)->limit(self::ROWS)->get();
        $types = DB::table('document_types')->whereIn('id', $documents->pluck('document_type_id'))->pluck('name', 'id');
        $arrivals = Arrivals::at($staff->office_id, $documents);
        // Only for work in this person's name. An earlier office's notes are not theirs to act on.
        $notes = DocumentHistory::assignmentNotes($documents->where('assigned_to', $staff->id)->modelKeys(), exceptBy: $staff);

        return ['total' => $total, 'documents' => $documents->map(fn (Document $document): array => [
            ...$document->only(['id', 'tracking_number', 'subject', 'priority', 'due_on']),
            'document_type' => $types[$document->document_type_id],
            'overdue' => $document->due_on < WorkingDays::today(),
            'step' => match (true) {
                $document->custody_status === 'in_transit' => 'receive',
                $document->custody_status === 'return_pending' => 'confirm_return',
                $document->assigned_to === $staff->id => 'mine',
                default => 'unassigned',
            },
            // A colleague's note says what is left to do, so it matters more than how the paper first arrived.
            'source' => $notes[$document->id] ?? $arrivals[$document->id] ?? null,
        ])->all()];
    }

    /** Where the office's other unfinished documents are now. */
    private function elsewhere(User $staff): array
    {
        $counts = $this->queues->countBy($this->queues->list($staff, 'elsewhere'), 'holding_office_id');

        return $this->busiestFirst($counts, Office::query()->whereIn('id', $counts->keys())->pluck('name', 'id'));
    }

    private function types(User $staff): array
    {
        $counts = $this->queues->countBy($this->queues->list($staff, 'on_hand'), 'document_type_id');

        return $this->busiestFirst($counts, DB::table('document_types')->whereIn('id', $counts->keys())->pluck('name', 'id'));
    }

    /** Every section, so the list keeps its order as work moves. Empty when the office has none. */
    private function sections(User $staff): array
    {
        $sections = $staff->office->sections()->active()->orderBy('name')->pluck('name', 'id');
        if ($sections->isEmpty()) {
            return [];
        }

        $counts = $this->queues->countBy($this->queues->list($staff, 'on_hand'), 'section_id');
        $rows = $sections->map(fn (string $name, int $id): array => [
            'id' => $id, 'name' => $name, 'yours' => $id === $staff->section_id,
            ...$counts[$id] ?? ['total' => 0, 'overdue' => 0],
        ])->values()->all();

        return isset($counts[0]) ? [...$rows, ['id' => 0, 'name' => null, 'yours' => false, ...$counts[0]]] : $rows;
    }

    /** Who has the office's documents. Includes staff who left with work still in their name. */
    private function people(User $staff): array
    {
        $counts = $this->queues->countBy($this->queues->list($staff, 'on_hand'), 'assigned_to');
        $people = User::query()->whereIn('id', $counts->keys())
            ->orWhere(fn ($query) => $query->where('office_id', $staff->office_id)->where('is_active', true))
            ->get(['id', 'name', 'office_id', 'is_active']);

        return [
            'unassigned' => $counts[0] ?? ['total' => 0, 'overdue' => 0],
            'staff' => $people->map(fn (User $person): array => [
                ...$person->only(['id', 'name']),
                'left' => ! $person->is_active || $person->office_id !== $staff->office_id,
                ...$counts[$person->id] ?? ['total' => 0, 'overdue' => 0],
            ])->sortBy([['overdue', 'desc'], ['total', 'desc'], ['name', 'asc']])->values()->all(),
        ];
    }

    /**
     * @param  Collection<int, array{total: int, overdue: int}>  $counts
     * @param  Collection<int, string>  $names
     */
    private function busiestFirst(Collection $counts, Collection $names): array
    {
        return $counts->map(fn (array $count, int $id): array => ['id' => $id, 'name' => $names[$id], ...$count])
            ->sortBy([['overdue', 'desc'], ['total', 'desc'], ['name', 'asc']])->values()->all();
    }
}
