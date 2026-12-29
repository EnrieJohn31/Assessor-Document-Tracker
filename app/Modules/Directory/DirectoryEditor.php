<?php

namespace App\Modules\Directory;

use App\Models\User;
use App\Modules\Audit\AdminAudit;
use App\Modules\Directory\Models\Office;
use App\Modules\Directory\Models\Section;
use App\Modules\Documents\Document;
use App\Modules\Identity\AdministratorAction;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;

class DirectoryEditor
{
    public function addOffice(User $actor, array $data): void
    {
        AdministratorAction::run($actor, function (User $actor) use ($data): void {
            $office = Office::query()->create($data);
            AdminAudit::record('office.created', $actor, ['after' => $data], target: "{$office->code} · {$office->name}");
        });
    }

    public function addSection(User $actor, Office $office, array $data): void
    {
        AdministratorAction::run($actor, function (User $actor) use ($office, $data): void {
            $section = $office->sections()->create($data);
            AdminAudit::record('section.created', $actor, ['after' => $data], target: "{$office->code} · {$section->name}");
        });
    }

    public function updateOffice(User $actor, Office $office, array $data): void
    {
        AdministratorAction::run($actor, function (User $actor) use ($office, $data): void {
            // Staff assignment and document intake lock the same row, so neither can slip in while an office retires.
            $current = Office::query()->lockForUpdate()->findOrFail($office->id);
            $this->save('office', $actor, $current, $data, "{$current->code} · {$current->name}", 'office_id', 'holding_office_id');
        });
    }

    public function updateSection(User $actor, Section $section, array $data): void
    {
        AdministratorAction::run($actor, function (User $actor) use ($section, $data): void {
            $office = Office::query()->lockForUpdate()->findOrFail($section->office_id);
            $current = Section::query()->lockForUpdate()->findOrFail($section->id);
            $this->save('section', $actor, $current, $data, "{$office->code} · {$current->name}", 'section_id', 'section_id');
        });
    }

    private function save(
        string $kind,
        User $actor,
        Office|Section $entry,
        array $data,
        string $target,
        string $staffColumn,
        string $documentColumn,
    ): void {
        $before = $entry->only(['name', 'is_active']);
        $entry->forceFill($data);
        if (! $entry->isDirty()) {
            return;
        }

        if ($entry->isDirty('is_active') && ! $entry->is_active) {
            $staff = User::query()->where('is_active', true)->where($staffColumn, $entry->id)->count();
            $documents = Document::query()->whereNull('completed_at')->where($documentColumn, $entry->id)->count();
            if ($entry instanceof Office) {
                // Documents another office holds that are on their way here, whether sent or returned.
                $documents += Document::query()->where('holding_office_id', '!=', $entry->id)
                    ->whereHas('openTransfer', fn (Builder $open) => $open
                        ->where(fn (Builder $office) => $office->where('to_office_id', $entry->id)->orWhere('from_office_id', $entry->id)))
                    ->count();
            }
            if ($staff > 0 || $documents > 0) {
                throw ValidationException::withMessages([
                    'is_active' => "This {$kind} still has active staff ({$staff}) or open documents ({$documents}). Move them before retiring it.",
                ]);
            }
        }

        $entry->save();
        AdminAudit::record("{$kind}.updated", $actor, [
            'before' => $before,
            'after' => $entry->only(['name', 'is_active']),
        ], target: $target);
    }
}
