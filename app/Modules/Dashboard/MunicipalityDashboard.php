<?php

namespace App\Modules\Dashboard;

use App\Models\User;
use App\Modules\Audit\AdminAudit;
use App\Modules\Directory\Models\Office;
use App\Modules\Documents\DocumentQueues;
use App\Modules\Documents\WorkingDays;
use App\Modules\Identity\AccountsNeedingHelp;
use App\Modules\Identity\StaffRole;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

/** The System Admin's dashboard. This account belongs to no office, so it looks after all of them. */
class MunicipalityDashboard
{
    private const CARDS = ['on_hand', 'to_receive', 'overdue'];

    public function __construct(private DocumentQueues $queues, private AccountsNeedingHelp $accounts) {}

    public function for(User $admin): array
    {
        $offices = $this->offices();

        return [
            'counts' => array_map(fn (string $view): array => [
                'view' => $view,
                ...$this->queues->count($this->queues->list($admin, $view)),
            ], self::CARDS),
            'offices' => $offices,
            'office_total' => Office::query()->active()->count(),
            'setup' => [
                'needs_holidays' => ! WorkingDays::hasUpcomingHolidays(),
                'offices_without_admin' => Office::query()->active()
                    ->whereNotIn('id', $this->activeStaff()->where('role', StaffRole::OfficeAdmin->value)->select('office_id'))
                    ->orderBy('name')->pluck('name'),
            ],
            'accounts' => $this->accounts->summary($admin, 5),
            'changes' => AdminAudit::latest(5),
        ];
    }

    /** Offices with unfinished documents, those with late ones first. */
    private function offices(): array
    {
        $lists = $this->queues->byOffice();
        $staffed = $this->activeStaff()->distinct()->pluck('office_id');

        return Office::query()->whereIn('id', array_keys($lists))->get(['id', 'name'])
            ->map(fn (Office $office): array => [
                ...$office->only(['id', 'name']),
                ...$lists[$office->id],
                'waiting_since' => ($since = $lists[$office->id]['waiting_since']) === null
                    ? null
                    : CarbonImmutable::parse($since, 'UTC')->toIso8601String(),
                'has_staff' => $staffed->contains($office->id),
            ])
            ->sortBy([['overdue', 'desc'], ['to_receive', 'desc'], ['on_hand', 'desc'], ['name', 'asc']])->values()->all();
    }

    /** @return Builder<User> */
    private function activeStaff(): Builder
    {
        return User::query()->where('is_active', true)->whereNotNull('office_id');
    }
}
