<?php

namespace Tests\Feature\Documents;

use App\Models\User;
use App\Modules\Directory\Models\Office;
use App\Modules\Documents\Document;
use App\Modules\Identity\StaffRole;
use Database\Seeders\DocumentRegisterSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DocumentAmendmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_corrections_keep_the_old_values_reason_and_due_date(): void
    {
        $staff = User::factory()->create();
        $document = $this->register($staff);
        $due = $document->due_on;

        $this->patch(route('documents.update', $document), $this->correction($document, [
            'subject' => 'Corrected subject',
            'received_on' => '2026-12-09',
            'document_type_id' => $this->typeId('other'),
            'reason' => 'Typing mistake at intake',
        ]))->assertRedirect(route('documents.show', $document));

        $fresh = $document->fresh();
        $this->assertSame('Corrected subject', $fresh->subject);
        $this->assertSame('2026-12-09', $fresh->received_on);
        $this->assertSame($due, $fresh->due_on);
        $this->assertSame($document->tracking_number, $fresh->tracking_number);
        $this->assertSame(2, $fresh->version);

        $this->get(route('documents.show', $document))->assertInertia(fn (Assert $page) => $page
            ->has('events', 2)
            ->where('events.0.action', 'corrected')
            ->where('events.0.actor', $staff->name)
            ->where('events.0.reason', 'Typing mistake at intake')
            ->where('events.0.changes', fn ($changes) => collect($changes)->sortBy('field')->values()->all() === [
                ['field' => 'document_type', 'before' => 'Incoming Letter / Memo', 'after' => 'Other'],
                ['field' => 'received_on', 'before' => '2026-12-10', 'after' => '2026-12-09'],
                ['field' => 'subject', 'before' => 'Incoming document', 'after' => 'Corrected subject'],
            ])
            ->where('events.1.changes', []));
    }

    public function test_corrections_reject_stale_empty_and_unexplained_changes(): void
    {
        $document = $this->register(User::factory()->create());
        $url = route('documents.update', $document);

        $this->patchJson($url, $this->correction($document))->assertJsonValidationErrors('reason');
        $this->patchJson($url, $this->correction($document, ['subject' => 'New', 'reason' => '']))->assertJsonValidationErrors('reason');
        $this->patchJson($url, $this->correction($document, ['origin' => 'incoming', 'sender' => '']))->assertJsonValidationErrors('sender');
        $this->patch($url, $this->correction($document, ['subject' => 'First change']))->assertRedirect();
        $this->patchJson($url, $this->correction($document, ['subject' => 'Second change']))->assertJsonValidationErrors('version');

        $this->assertSame('First change', $document->fresh()->subject);
        $this->assertDatabaseCount('document_events', 2);
    }

    public function test_a_retired_choice_can_stay_but_cannot_be_newly_selected(): void
    {
        $document = $this->register(User::factory()->create());
        DB::table('document_types')->whereIn('code', ['incoming_letter', 'other'])->update(['is_active' => false]);

        $this->get(route('documents.edit', $document))->assertInertia(fn (Assert $page) => $page
            ->component('documents/edit')
            ->where('document_types', fn ($types) => $types->contains('id', $document->document_type_id)
                && ! $types->contains('id', $this->typeId('other'))));
        $this->patchJson(route('documents.update', $document), $this->correction($document, ['document_type_id' => $this->typeId('other')]))
            ->assertJsonValidationErrors('document_type_id');
        $this->patch(route('documents.update', $document), $this->correction($document, ['subject' => 'Kept its type']))->assertRedirect();
        $this->assertSame('Kept its type', $document->fresh()->subject);
    }

    public function test_only_administrators_of_the_holding_office_adjust_the_due_date(): void
    {
        $staff = User::factory()->create();
        $document = $this->register($staff);
        $url = route('documents.deadline', $document);
        $change = ['version' => 1, 'due_on' => '2027-01-29', 'reason' => 'Client asked for more time'];
        $other = Office::query()->create(['code' => 'ASSR', 'name' => 'Assessor']);

        $this->patchJson($url, $change)->assertForbidden();
        $this->get(route('documents.show', $document))->assertInertia(fn (Assert $page) => $page
            ->where('can', ['correct' => true, 'adjust_due_date' => false]));

        $outsider = User::factory()->create(['role' => StaffRole::OfficeAdmin, 'office_id' => $other->id]);
        $this->actingAs($outsider)->patchJson($url, $change)->assertNotFound();
        $this->get(route('documents.edit', $document))->assertNotFound();
        $this->patchJson(route('documents.update', $document), $this->correction($document, ['subject' => 'x']))->assertNotFound();

        $admin = User::factory()->create(['role' => StaffRole::OfficeAdmin, 'office_id' => $staff->office_id]);
        $original = $document->original_due_on;
        $this->actingAs($admin)->patchJson($url, [...$change, 'due_on' => '2026-12-09'])->assertJsonValidationErrors('due_on');
        $this->patchJson($url, [...$change, 'due_on' => $document->due_on])->assertJsonValidationErrors('due_on');
        $this->patch($url, $change)->assertRedirect();
        $this->assertSame('2027-01-29', $document->fresh()->due_on);
        $this->assertSame($original, $document->fresh()->original_due_on);

        // The System Admin has no office, so the holding office is recorded on the event.
        $system = User::factory()->create(['role' => StaffRole::SystemAdmin, 'office_id' => null]);
        $this->actingAs($system)->patch($url, [...$change, 'version' => 2, 'due_on' => '2027-02-01'])->assertRedirect();
        $this->assertDatabaseHas('document_events', [
            'actor_id' => $system->id, 'office_id' => $staff->office_id, 'action' => 'due_date_adjusted',
        ]);
    }

    public function test_documents_away_from_the_office_or_completed_cannot_be_changed(): void
    {
        $document = $this->register(User::factory()->create());
        foreach ([['custody_status' => 'in_transit'], ['custody_status' => 'on_hand', 'completed_at' => now()]] as $state) {
            $document->forceFill($state)->save();
            $this->patchJson(route('documents.update', $document), $this->correction($document, ['subject' => 'x']))->assertForbidden();
        }
    }

    public function test_staff_pass_a_document_to_a_colleague_with_a_note(): void
    {
        $staff = User::factory()->create();
        [$jackie, $maria, $suspended] = array_map(fn (array $extra): User => User::factory()->create(['office_id' => $staff->office_id, ...$extra]), [
            ['name' => 'Jackie'], ['name' => 'Maria'], ['is_active' => false],
        ]);
        $other = Office::query()->create(['code' => 'ASSR', 'name' => 'Assessor']);
        $outsider = User::factory()->create(['office_id' => $other->id]);
        $document = $this->register($staff);
        $url = route('documents.assign', $document);

        $this->patchJson($url, ['version' => 1])->assertJsonValidationErrors('assigned_to');
        foreach ([$suspended, $outsider] as $person) {
            $this->patchJson($url, ['version' => 1, 'assigned_to' => $person->id])->assertJsonValidationErrors('assigned_to');
        }
        // The first assignment explains itself. Passing it on needs a note.
        $this->patch($url, ['version' => 1, 'assigned_to' => $jackie->id])->assertRedirect(route('documents.show', $document));
        $this->actingAs($jackie)->get(route('documents.show', $document))->assertInertia(fn (Assert $page) => $page
            ->where('assignees', fn ($choices) => $choices->pluck('id')->sort()->values()->all() === [$staff->id, $maria->id]));
        $this->patchJson($url, ['version' => 2, 'assigned_to' => $maria->id, 'note' => ' '])->assertJsonValidationErrors('note');
        $this->patchJson($url, ['version' => 2, 'assigned_to' => $jackie->id, 'note' => 'x'])->assertJsonValidationErrors('assigned_to');
        $this->patchJson($url, ['version' => 1, 'assigned_to' => $maria->id, 'note' => 'x'])->assertJsonValidationErrors('version');
        $this->patch($url, ['version' => 2, 'assigned_to' => $maria->id, 'note' => 'Missing tax declaration'])->assertRedirect();

        $this->assertSame([$maria->id, 'on_hand'], [$document->fresh()->assigned_to, $document->fresh()->custody_status]);
        $this->actingAs($maria)->get(route('documents.index', ['view' => 'mine']))
            ->assertInertia(fn (Assert $page) => $page->has('documents.data', 1));
        $this->get(route('documents.show', $document))->assertInertia(fn (Assert $page) => $page
            ->where('events.0.action', 'assigned')
            ->where('events.0.actor', 'Jackie')
            ->where('events.0.note', 'Missing tax declaration')
            ->where('events.0.changes', [['field' => 'assigned_to', 'before' => 'Jackie', 'after' => 'Maria']])
            ->where('events.1.changes', [['field' => 'assigned_to', 'before' => null, 'after' => 'Jackie']]));

        $change = ['version' => 3, 'assigned_to' => $jackie->id, 'note' => 'x'];
        $this->actingAs($outsider)->patchJson($url, $change)->assertNotFound();
        $system = User::factory()->create(['role' => StaffRole::SystemAdmin, 'office_id' => null]);
        $this->actingAs($system)->patchJson($url, $change)->assertForbidden();
        $this->get(route('documents.show', $document))->assertInertia(fn (Assert $page) => $page->where('assignees', []));
        $document->fresh()->forceFill(['custody_status' => 'in_transit'])->save();
        $this->actingAs($maria)->patchJson($url, $change)->assertForbidden();
    }

    public function test_register_filters_by_stage_assignee_and_dates(): void
    {
        $staff = User::factory()->create();
        $colleague = User::factory()->create(['office_id' => $staff->office_id]);
        $first = $this->register($staff, ['assigned_to' => $colleague->id]);
        $second = $this->register($staff, ['received_on' => '2026-12-01']);
        $second->forceFill(['work_stage' => 'for_review'])->save();

        foreach ([
            [['stage' => 'for_review'], $second],
            [['assignee' => $colleague->id], $first],
            [['from' => '2026-12-10', 'to' => '2026-12-10'], $first],
            [['date_field' => 'due_on', 'to' => $second->due_on], $second],
        ] as [$filters, $expected]) {
            $this->get(route('documents.index', $filters))->assertInertia(fn (Assert $page) => $page
                ->has('documents.data', 1)->where('documents.data.0.id', $expected->id)
                ->has('assignees', 1)->where('assignees.0.id', $colleague->id));
        }

        // Another office must not learn who is assigned to these documents.
        $other = Office::query()->create(['code' => 'ASSR', 'name' => 'Assessor']);
        $this->actingAs(User::factory()->create(['office_id' => $other->id]))
            ->get(route('documents.index', ['assignee' => $colleague->id]))
            ->assertInertia(fn (Assert $page) => $page->has('documents.data', 0)->has('assignees', 0));
    }

    private function register(User $staff, array $overrides = []): Document
    {
        $this->seed(DocumentRegisterSeeder::class);
        $this->actingAs($staff)->post(route('documents.store'), [
            'submission_key' => (string) Str::uuid(),
            'received_on' => '2026-12-10',
            'origin' => 'incoming',
            'sender' => 'Example sender',
            'subject' => 'Incoming document',
            'priority' => 'normal',
            'document_type_id' => $this->typeId('incoming_letter'),
            'processing_category_id' => DB::table('processing_categories')->where('code', 'simple')->value('id'),
            ...$overrides,
        ])->assertRedirect();

        return Document::query()->latest('id')->firstOrFail();
    }

    private function correction(Document $document, array $overrides = []): array
    {
        return [
            ...$document->only([
                'version', 'subject', 'origin', 'sender', 'document_type_id', 'processing_category_id', 'priority', 'received_on',
                'legacy_reference', 'lot_number', 'tax_declaration_number', 'property_location', 'remarks',
            ]),
            'reason' => 'Test correction',
            ...$overrides,
        ];
    }

    private function typeId(string $code): int
    {
        return (int) DB::table('document_types')->where('code', $code)->value('id');
    }
}
