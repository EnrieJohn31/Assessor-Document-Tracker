<?php

namespace App\Modules\Documents;

use App\Models\User;
use App\Modules\Audit\AdminAudit;
use App\Modules\Identity\AdministratorAction;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class RegisterSettings
{
    /** Audit prefix for each configurable list. */
    private const LISTS = [
        'document_types' => 'document_type',
        'processing_categories' => 'processing_category',
        'return_reasons' => 'return_reason',
    ];

    public function add(User $actor, string $table, array $data): void
    {
        AdministratorAction::run($actor, function (User $actor) use ($table, $data): void {
            DB::table($table)->insert([...$data, 'code' => $this->newCode($table, $data['name'])]);
            AdminAudit::record(self::LISTS[$table].'.created', $actor, ['after' => $data], target: $data['name']);
        });
    }

    public function update(User $actor, string $table, int $id, array $data): void
    {
        AdministratorAction::run($actor, function (User $actor) use ($table, $id, $data): void {
            // Lock the whole list so that at least one entry every office can use stays active.
            $entries = DB::table($table)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $current = $entries->get($id) ?? abort(404);
            $before = array_intersect_key((array) $current, $data);
            $before['is_active'] = (bool) $before['is_active'];
            if (AdminAudit::changes(['before' => $before, 'after' => $data]) === []) {
                return;
            }
            $shared = $entries->filter(fn (object $entry): bool => $entry->is_active && ($entry->office_id ?? null) === null);
            if (! $data['is_active'] && $shared->has($id) && $shared->count() === 1) {
                throw ValidationException::withMessages(['is_active' => 'Keep at least one active entry so every office has a choice.']);
            }

            DB::table($table)->where('id', $id)->update($data);
            AdminAudit::record(self::LISTS[$table].'.updated', $actor, ['before' => $before, 'after' => $data], target: $current->name);
        });
    }

    public function saveHoliday(User $actor, string $date, string $name): void
    {
        AdministratorAction::run($actor, fn (User $actor) => $this->writeHoliday($actor, $date, $name));
    }

    /** The deployment command calls this without a signed-in actor. */
    public function writeHoliday(?User $actor, string $date, string $name): void
    {
        DB::transaction(function () use ($actor, $date, $name): void {
            $existing = DB::table('holidays')->where('date', $date)->lockForUpdate()->value('name');
            if ($existing === $name) {
                return;
            }
            DB::table('holidays')->upsert([['date' => $date, 'name' => $name]], ['date'], ['name']);
            AdminAudit::record('holiday.saved', $actor, [
                'before' => ['name' => $existing],
                'after' => ['name' => $name],
            ], target: $date);
        });
    }

    public function removeHoliday(User $actor, string $date): void
    {
        AdministratorAction::run($actor, function (User $actor) use ($date): void {
            $name = DB::table('holidays')->where('date', $date)->lockForUpdate()->value('name');
            if ($name === null) {
                return;
            }
            DB::table('holidays')->where('date', $date)->delete();
            AdminAudit::record('holiday.removed', $actor, ['before' => ['name' => $name]], target: $date);
        });
    }

    private function newCode(string $table, string $name): string
    {
        $code = Str::limit(Str::slug($name, '_'), 32, '');

        return $code === '' || DB::table($table)->where('code', $code)->exists()
            ? rtrim(Str::limit($code, 23, ''), '_').'_'.Str::lower(Str::random(8))
            : $code;
    }
}
