<?php

namespace App\Modules\Identity;

use App\Models\User;
use App\Modules\Directory\Models\Office;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class StaffAccountController
{
    public function __construct(private StaffAccounts $accounts) {}

    public function index(Request $request, StaffPolicy $policy, AccountsNeedingHelp $needingHelp): Response
    {
        Gate::authorize('viewAny', User::class);
        $search = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'needs_help' => ['nullable', 'boolean'],
        ])['search'] ?? '';
        $actor = $request->user();
        $onlyNeedingHelp = $request->boolean('needs_help');

        $accounts = ($onlyNeedingHelp ? $needingHelp->for($actor) : $policy->visibleAccounts($actor))
            ->with(['office:id,name,code', 'section:id,name'])
            ->when($search !== '', fn (Builder $query) => $query->where(
                fn (Builder $filter) => $filter->whereLike('name', "%{$search}%")
                    ->orWhereLike('username', "%{$search}%"),
            ))
            ->orderBy('name')->orderBy('id')->paginate(25)->withQueryString();

        return Inertia::render('staff/index', [
            'accounts' => $accounts->through(fn (User $account) => [
                ...$this->account($account),
                'can_manage' => $policy->update($actor, $account),
                'office_name' => $account->office?->name,
                'section_name' => $account->section?->name,
            ]),
            'search' => $search,
            'needs_help' => $onlyNeedingHelp,
        ]);
    }

    public function create(Request $request): Response
    {
        Gate::authorize('create', User::class);

        return $this->form($request);
    }

    public function store(Request $request): JsonResponse
    {
        Gate::authorize('create', User::class);
        $data = $this->validateProfile($request);
        try {
            [$account, $password] = $this->accounts->create($data, $request->user());
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['profile' => 'The username, email, or office administrator assignment is already in use.']);
        }

        return $this->credentials($account, $password, 201);
    }

    public function edit(Request $request, User $staff): Response
    {
        Gate::authorize('update', $staff);

        return $this->form($request, $staff);
    }

    public function update(Request $request, User $staff): RedirectResponse
    {
        Gate::authorize('update', $staff);
        $data = $this->validateProfile($request, $staff);
        try {
            $this->accounts->update($request->user(), $staff, $data);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['profile' => 'The email or office administrator assignment is already in use.']);
        }

        return back()->with('staff_status', 'Staff account updated.');
    }

    public function reset(Request $request, User $staff): JsonResponse
    {
        Gate::authorize('update', $staff);

        return $this->credentials($staff, $this->accounts->resetPassword($request->user(), $staff));
    }

    public function status(Request $request, User $staff): RedirectResponse
    {
        Gate::authorize('update', $staff);
        $request->validate(['is_active' => ['required', 'boolean']]);
        $active = $request->boolean('is_active');
        $this->accounts->setActive($request->user(), $staff, $active);

        return back()->with('staff_status', $active ? 'Staff account reactivated.' : 'Staff account suspended.');
    }

    public function unlock(Request $request, User $staff): RedirectResponse
    {
        Gate::authorize('update', $staff);
        $this->accounts->unlock($request->user(), $staff);

        return back()->with('staff_status', 'Staff account unlocked.');
    }

    private function validateProfile(Request $request, ?User $staff = null): array
    {
        if (! $staff) {
            $request->merge(['username' => Str::lower($request->string('username')->trim()->value())]);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => $staff
                ? ['prohibited']
                : ['required', 'regex:/^[a-z0-9][a-z0-9._-]*$/D', 'min:3', 'max:64', 'unique:users,username'],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users')->ignore($staff?->id)],
            'role' => ['required', Rule::in([StaffRole::Staff->value, StaffRole::OfficeAdmin->value])],
            'office_id' => ['required', 'integer', 'min:1'],
            'section_id' => ['nullable', 'integer', 'min:1'],
        ]);
        $data['office_id'] = (int) $data['office_id'];
        $data['section_id'] = isset($data['section_id']) ? (int) $data['section_id'] : null;

        return $data;
    }

    private function form(Request $request, ?User $staff = null): Response
    {
        $actor = $request->user();
        $offices = Office::query()->active()
            ->when($actor->role === StaffRole::OfficeAdmin, fn (Builder $query) => $query->whereKey($actor->office_id))
            ->with(['sections' => fn ($query) => $query->active()->orderBy('name')->select('id', 'office_id', 'name')])
            ->orderBy('name')->get(['id', 'name', 'code']);

        return Inertia::render('staff/form', [
            'account' => $staff ? $this->account($staff) : null,
            'offices' => $offices,
            'can_assign_admin' => $actor->role === StaffRole::SystemAdmin,
            'status' => $request->session()->get('staff_status'),
        ]);
    }

    private function account(User $staff): array
    {
        return $staff->only([
            'id', 'name', 'username', 'email', 'role', 'office_id', 'section_id',
            'is_active', 'must_change_password', 'locked_until', 'last_login_at',
        ]) + ['is_locked' => $staff->locked_until?->isFuture() ?? false];
    }

    private function credentials(User $account, string $password, int $status = 200): JsonResponse
    {
        return response()->json([
            'username' => $account->username,
            'temporary_password' => $password,
        ], $status)->header('Cache-Control', 'no-store, private');
    }
}
