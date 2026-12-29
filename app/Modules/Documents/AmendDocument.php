<?php

namespace App\Modules\Documents;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class AmendDocument
{
    /** Fields staff may correct. Changing them never moves the due date. */
    public const FIELDS = [
        'subject', 'origin', 'sender', 'document_type_id', 'processing_category_id', 'priority', 'received_on',
        'legacy_reference', 'lot_number', 'tax_declaration_number', 'property_location', 'remarks',
    ];

    /** Lists whose entry names are copied into history, so later renames leave past entries intact. */
    private const LISTS = [
        'document_type_id' => ['document_types', 'document_type', 'Choose an active document type.'],
        'processing_category_id' => ['processing_categories', 'processing_category', 'Choose an active processing category.'],
    ];

    public function correct(User $staff, Document $document, array $input): void
    {
        $values = [];
        foreach (self::FIELDS as $field) {
            $value = $input[$field] ?? null;
            $values[$field] = isset(self::LISTS[$field]) ? (int) $value : $value;
        }
        if ($values['origin'] !== 'incoming') {
            $values['sender'] = null;
        }

        $this->change($staff, $document, 'correct', 'corrected', $values, $input);
    }

    public function adjustDueDate(User $staff, Document $document, array $input): void
    {
        $this->change($staff, $document, 'adjustDueDate', 'due_date_adjusted', ['due_on' => $input['due_on']], $input);
    }

    private function change(User $staff, Document $document, string $ability, string $action, array $values, array $input): void
    {
        DB::transaction(function () use ($staff, $document, $ability, $action, $values, $input): void {
            $actor = $staff->newQuery()->lockForUpdate()->findOrFail($staff->id);
            abort_unless($actor->access_version === $staff->access_version, 403);
            $current = Document::query()->lockForUpdate()->findOrFail($document->id);
            Gate::forUser($actor)->authorize($ability, $current);

            $current->checkVersion((int) $input['version']);
            if (isset($values['due_on']) && $values['due_on'] < $current->received_on) {
                throw ValidationException::withMessages(['due_on' => 'Choose a due date on or after the received date.']);
            }

            $current->forceFill($values);
            $changed = array_keys($current->getDirty());
            if ($changed === []) {
                throw ValidationException::withMessages([
                    isset($values['due_on']) ? 'due_on' : 'reason' => 'Nothing has changed yet. Edit the record before saving.',
                ]);
            }

            $before = [];
            $after = [];
            foreach ($changed as $field) {
                $label = self::LISTS[$field][1] ?? $field;
                $before[$label] = $this->describe($field, $current->getOriginal($field));
                $after[$label] = $this->describe($field, $current->getAttribute($field), mustBeActive: true);
            }

            $current->version++;
            $current->save();

            // The System Admin has no office, so the event belongs to the office that holds the document.
            DocumentHistory::record($current, $actor, $current->holding_office_id, $action, [
                'reason' => $input['reason'],
                'before' => $before,
                'after' => $after,
            ]);
        }, 3);
    }

    private function describe(string $field, mixed $value, bool $mustBeActive = false): mixed
    {
        if (! isset(self::LISTS[$field])) {
            return $value;
        }

        [$table, , $message] = self::LISTS[$field];
        $name = DB::table($table)->where('id', $value)
            ->when($mustBeActive, fn ($query) => $query->where('is_active', true))->value('name');
        if ($name === null) {
            throw ValidationException::withMessages([$field => $message]);
        }

        return $name;
    }
}
