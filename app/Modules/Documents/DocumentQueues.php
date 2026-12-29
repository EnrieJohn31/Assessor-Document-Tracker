<?php

namespace App\Modules\Documents;

use App\Models\User;
use App\Modules\Identity\StaffRole;
use App\Modules\Routing\Transfer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * The lists staff work from. The dashboard counts them and the register shows them, so a number always matches its list.
 *
 * Each unfinished document an office can see is in exactly one of these: to receive, on hand, sent, or elsewhere.
 */
class DocumentQueues
{
    public const VIEWS = [
        'all', 'needs_action', 'to_receive', 'on_hand', 'unassigned', 'sent', 'mine', 'overdue', 'elsewhere', 'late_elsewhere',
    ];

    /** A document without its own section belongs to the section of the person it is assigned to. */
    private const SECTION = 'COALESCE(documents.section_id, (SELECT sections.id FROM users
        JOIN sections ON sections.id = users.section_id AND sections.office_id = documents.holding_office_id
        WHERE users.id = documents.assigned_to))';

    public function __construct(private DocumentPolicy $policy) {}

    /**
     * The System Admin belongs to no office, so their lists cover every office until they choose one.
     *
     * @return Builder<Document>
     */
    public function list(User $staff, string $view, ?int $chosenOffice = null): Builder
    {
        $everyOffice = $staff->role === StaffRole::SystemAdmin;
        $office = $everyOffice ? $chosenOffice : $staff->office_id;
        $documents = $everyOffice && $office === null ? Document::query() : $this->policy->visibleToOffice($office);

        return match ($view) {
            'all' => $documents,
            'needs_action' => $this->needingAction($documents, $staff, $office),
            'to_receive' => $documents->whereIn('id', $this->waitingFor($office)),
            'on_hand' => $this->onHand($documents, $office),
            'unassigned' => $this->onHand($documents, $office)->whereNull('assigned_to'),
            'sent' => $documents->whereIn('id', $this->sentBy($office)),
            'mine' => $documents->whereNull('completed_at')->where('assigned_to', $staff->id),
            'overdue' => $this->late($documents)->when($office, fn (Builder $query) => $query
                ->where(fn (Builder $ours) => $this->onHand($ours, $office)
                    ->orWhereIn('id', $this->waitingFor($office))
                    ->orWhereIn('id', $this->sentBy($office)))),
            'elsewhere' => $this->elsewhere($documents, $office),
            'late_elsewhere' => $this->late($this->elsewhere($documents, $office)),
        };
    }

    /**
     * The person's own work first, then late documents, then urgent ones, then whatever is due next.
     *
     * @param  Builder<Document>  $documents
     * @return Builder<Document>
     */
    public function mostPressingFirst(Builder $documents, User $staff): Builder
    {
        return $documents
            ->orderByRaw('CASE WHEN assigned_to = ? THEN 0 ELSE 1 END', [$staff->id])
            ->orderByRaw('CASE WHEN due_on < ? THEN 0 ELSE 1 END', [WorkingDays::today()])
            ->orderByRaw("CASE WHEN priority = 'urgent' THEN 0 ELSE 1 END")
            ->orderBy('due_on')->orderBy('id');
    }

    /**
     * @param  Builder<Document>  $documents
     * @param  int  $section  0 finds documents without a section.
     * @return Builder<Document>
     */
    public function inSection(Builder $documents, int $section): Builder
    {
        return $section === 0
            ? $documents->whereRaw(self::SECTION.' IS NULL')
            : $documents->whereRaw(self::SECTION.' = ?', [$section]);
    }

    /**
     * @param  Builder<Document>  $documents
     * @return array{total: int, overdue: int}
     */
    public function count(Builder $documents): array
    {
        $row = $documents->toBase()->selectRaw('COUNT(*) as total, '.$this->countLate(), [WorkingDays::today()])->first();

        return ['total' => (int) $row->total, 'overdue' => (int) $row->overdue];
    }

    /**
     * Count a list for each document type, holding office, assignee, or section.
     *
     * @param  Builder<Document>  $documents
     * @return Collection<int, array{total: int, overdue: int}> keyed by ID, with 0 for documents that have none
     */
    public function countBy(Builder $documents, string $column): Collection
    {
        $group = $column === 'section_id' ? self::SECTION : $column;

        return $documents->toBase()
            ->selectRaw("{$group} as group_key, COUNT(*) as total, ".$this->countLate(), [WorkingDays::today()])
            ->groupBy('group_key')->get()
            ->mapWithKeys(fn (object $row): array => [
                (int) $row->group_key => ['total' => (int) $row->total, 'overdue' => (int) $row->overdue],
            ]);
    }

    /**
     * Every office's lists at once, by the same rules as its own dashboard.
     *
     * @return array<int, array{on_hand: int, to_receive: int, sent: int, overdue: int, waiting_since: ?string}> keyed by office ID
     */
    public function byOffice(): array
    {
        $offices = [];
        $add = function (int $office, string $list, object|array $row) use (&$offices): void {
            $row = (object) $row;
            $offices[$office] ??= ['on_hand' => 0, 'to_receive' => 0, 'sent' => 0, 'overdue' => 0, 'waiting_since' => null];
            $offices[$office][$list] += (int) $row->total;
            $offices[$office]['overdue'] += (int) $row->overdue;
            if ($list === 'to_receive') {
                $offices[$office]['waiting_since'] = min($offices[$office]['waiting_since'] ?? $row->since, $row->since);
            }
        };

        foreach ($this->countBy($this->onHand(Document::query(), null), 'holding_office_id') as $office => $row) {
            $add($office, 'on_hand', $row);
        }

        $open = Transfer::query()->toBase()->join('documents', 'documents.id', '=', 'transfers.open_document_id')
            ->selectRaw('from_office_id, to_office_id, status, COUNT(*) as total, MIN(COALESCE(returned_at, sent_at)) as since, '
                .$this->countLate(), [WorkingDays::today()])
            ->groupBy('from_office_id', 'to_office_id', 'status')->get();
        foreach ($open as $row) {
            [$receiver, $sender] = $row->status === Transfer::IN_TRANSIT
                ? [$row->to_office_id, $row->from_office_id]
                : [$row->from_office_id, $row->to_office_id];
            $add($receiver, 'to_receive', $row);
            $add($sender, 'sent', $row);
        }

        return $offices;
    }

    /**
     * What this person should look at next: papers to receive, their own work, and work nobody has taken yet.
     * Staff see untaken work for their own section. An Office Admin sees it for the whole office.
     */
    private function needingAction(Builder $documents, User $staff, ?int $office): Builder
    {
        $section = $staff->role === StaffRole::Staff ? $staff->section_id : null;

        return $documents->where(fn (Builder $any) => $any
            ->whereIn('id', $this->waitingFor($office))
            ->orWhere(fn (Builder $held) => $this->onHand($held, $office)
                ->where(fn (Builder $person) => $person->where('assigned_to', $staff->id)
                    ->orWhere(fn (Builder $untaken) => $untaken->whereNull('assigned_to')
                        ->when($section, fn (Builder $query) => $query
                            ->where(fn (Builder $ours) => $ours->whereNull('section_id')->orWhere('section_id', $section)))))));
    }

    private function onHand(Builder $documents, ?int $office): Builder
    {
        return $documents->where(fn (Builder $query) => $query->where('custody_status', 'on_hand')
            ->when($office, fn (Builder $held) => $held->where('holding_office_id', $office)));
    }

    /** Unfinished documents another office has, with nothing for this office to receive or wait for. */
    private function elsewhere(Builder $documents, ?int $office): Builder
    {
        return $documents->whereNull('completed_at')
            ->whereNot(fn (Builder $query) => $this->onHand($query, $office))
            ->whereNotIn('id', $this->waitingFor($office))
            ->whereNotIn('id', $this->sentBy($office));
    }

    private function late(Builder $documents): Builder
    {
        return $documents->whereNull('completed_at')->where('due_on', '<', WorkingDays::today());
    }

    /** Handoffs an office must act on: documents sent to it and its own documents coming back. */
    private function waitingFor(?int $office): Builder
    {
        return $this->openTransfers($office, 'to_office_id', 'from_office_id');
    }

    /** Handoffs another office must act on: documents this office sent, or returned to their sender. */
    private function sentBy(?int $office): Builder
    {
        return $this->openTransfers($office, 'from_office_id', 'to_office_id');
    }

    private function openTransfers(?int $office, string $inTransit, string $returning): Builder
    {
        return Transfer::query()->select('open_document_id')->whereNotNull('open_document_id')
            ->when($office, fn (Builder $query) => $query->where(fn (Builder $open) => $open
                ->where(fn (Builder $sent) => $sent->where('status', Transfer::IN_TRANSIT)->where($inTransit, $office))
                ->orWhere(fn (Builder $back) => $back->where('status', Transfer::RETURN_PENDING)->where($returning, $office))));
    }

    /** Counts late rows. Bind today's date to its placeholder. */
    private function countLate(): string
    {
        return 'SUM(CASE WHEN completed_at IS NULL AND due_on < ? THEN 1 ELSE 0 END) as overdue';
    }
}
