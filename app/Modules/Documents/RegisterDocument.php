<?php

namespace App\Modules\Documents;

use App\Models\User;
use App\Modules\Directory\Models\Office;
use App\Modules\Directory\Models\Section;
use App\Modules\Identity\StaffRole;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class RegisterDocument
{
    public function __construct(private WorkingDays $calendar) {}

    public function execute(User $staff, array $input): Document
    {
        return DB::transaction(function () use ($staff, $input): Document {
            $actor = $staff->newQuery()->lockForUpdate()->findOrFail($staff->id);
            abort_unless($actor->access_version === $staff->access_version, 403);
            Gate::forUser($actor)->authorize('create', Document::class);

            $selectedOffice = isset($input['office_id']) ? (int) $input['office_id'] : null;
            if ($actor->role !== StaffRole::SystemAdmin) {
                abort_if($selectedOffice !== null && $selectedOffice !== $actor->office_id, 403);
                $selectedOffice = $actor->office_id;
            }

            $details = [
                'origin_office_id' => $selectedOffice,
                'holding_office_id' => $selectedOffice,
                'document_type_id' => (int) $input['document_type_id'],
                'processing_category_id' => (int) $input['processing_category_id'],
                'section_id' => isset($input['section_id']) ? (int) $input['section_id'] : null,
                'assigned_to' => isset($input['assigned_to']) ? (int) $input['assigned_to'] : null,
                'origin' => $input['origin'],
                'sender' => $input['origin'] === 'incoming' ? $input['sender'] : null,
                'subject' => $input['subject'],
                'legacy_reference' => $input['legacy_reference'] ?? null,
                'lot_number' => $input['lot_number'] ?? null,
                'tax_declaration_number' => $input['tax_declaration_number'] ?? null,
                'property_location' => $input['property_location'] ?? null,
                'remarks' => $input['remarks'] ?? null,
                'priority' => $input['priority'],
                'received_on' => $input['received_on'],
            ];
            $fingerprint = hash('sha256', json_encode($details, JSON_THROW_ON_ERROR));

            // Locking the staff row serializes duplicate submissions from that account.
            $existing = Document::query()->where('registered_by', $actor->id)
                ->where('submission_key', $input['submission_key'])->first();
            if ($existing) {
                if ($existing->submission_fingerprint !== $fingerprint) {
                    throw ValidationException::withMessages([
                        'submission_key' => 'This form already saved a different document. Open Log document again to start a new entry.',
                    ]);
                }

                return $existing;
            }

            $this->checkAssignment($details);
            if (! DB::table('document_types')->where('is_active', true)->where('id', $details['document_type_id'])->exists()) {
                throw ValidationException::withMessages(['document_type_id' => 'Choose an active document type.']);
            }
            $category = DB::table('processing_categories')->where('is_active', true)->where('id', $details['processing_category_id'])->first();
            if (! $category) {
                throw ValidationException::withMessages(['processing_category_id' => 'Choose an active processing category.']);
            }

            $due = $this->calendar->deadline($details['received_on'], (int) $category->working_days);
            $year = CarbonImmutable::now(WorkingDays::TIMEZONE)->year;
            DB::table('tracking_counters')->insertOrIgnore(['year' => $year, 'last_number' => 0]);
            $counter = DB::table('tracking_counters')->where('year', $year)->lockForUpdate()->first();
            $number = (int) $counter->last_number + 1;

            if ($number > 999999) {
                throw ValidationException::withMessages(['submission_key' => 'The annual tracking sequence is full. Contact your System Administrator.']);
            }
            DB::table('tracking_counters')->where('year', $year)->update(['last_number' => $number]);

            $document = new Document;
            $document->forceFill([
                ...$details,
                'registered_by' => $actor->id,
                'submission_key' => $input['submission_key'],
                'submission_fingerprint' => $fingerprint,
                'tracking_number' => sprintf('%s-%04d-%06d', config('documents.tracking_prefix'), $year, $number),
                'qr_token' => bin2hex(random_bytes(24)),
                'original_due_on' => $due,
                'due_on' => $due,
            ])->save();

            $now = now();
            DB::table('document_events')->insert([
                'document_id' => $document->id,
                'actor_id' => $actor->id,
                'office_id' => $selectedOffice,
                'action' => 'registered',
                'details' => json_encode(['custody_status' => 'on_hand', 'due_on' => $due], JSON_THROW_ON_ERROR),
                'occurred_at' => $now,
                'created_at' => $now,
            ]);

            return $document;
        }, 3);
    }

    private function checkAssignment(array $details): void
    {
        $officeId = $details['origin_office_id'];
        if (! Office::query()->active()->whereKey($officeId)->exists()) {
            throw ValidationException::withMessages(['office_id' => 'Choose an active logging office.']);
        }
        if ($details['section_id'] !== null && ! Section::query()->active()->where('office_id', $officeId)->whereKey($details['section_id'])->exists()) {
            throw ValidationException::withMessages(['section_id' => 'Choose an active section in the logging office.']);
        }
        if ($details['assigned_to'] !== null && ! User::query()->where('is_active', true)->where('office_id', $officeId)->whereKey($details['assigned_to'])->exists()) {
            throw ValidationException::withMessages(['assigned_to' => 'Choose an active staff member in the logging office.']);
        }
    }
}
