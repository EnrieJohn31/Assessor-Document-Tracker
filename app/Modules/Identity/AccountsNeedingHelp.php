<?php

namespace App\Modules\Identity;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/** Active accounts an administrator can help with: locked, without an office, or still on a temporary password. */
class AccountsNeedingHelp
{
    public function __construct(private StaffPolicy $policy) {}

    /** @return Builder<User> */
    public function for(User $administrator): Builder
    {
        return $this->policy->visibleAccounts($administrator)
            ->where('is_active', true)->where('role', '!=', StaffRole::SystemAdmin->value)
            ->where(fn (Builder $any) => $any
                ->where('locked_until', '>', now())
                ->orWhereNull('office_id')
                ->orWhere('must_change_password', true));
    }

    /**
     * The first few accounts, and how many there are in all. Locked staff cannot work until someone helps, so they lead.
     *
     * @return array{total: int, accounts: list<array{id: int, name: string, office: ?string, problem: string}>}
     */
    public function summary(User $administrator, int $limit): array
    {
        $accounts = $this->for($administrator)->with('office:id,name')
            ->orderByRaw('CASE WHEN locked_until > ? THEN 0 WHEN office_id IS NULL THEN 1 ELSE 2 END', [now()])
            ->orderBy('name')->orderBy('id')->limit($limit)->get();

        return [
            'total' => $this->for($administrator)->count(),
            'accounts' => $accounts->map(fn (User $account): array => [
                'id' => $account->id,
                'name' => $account->name,
                'office' => $account->office?->name,
                'problem' => match (true) {
                    $account->locked_until?->isFuture() ?? false => 'locked',
                    $account->office_id === null => 'no_office',
                    default => 'temporary_password',
                },
            ])->all(),
        ];
    }
}
