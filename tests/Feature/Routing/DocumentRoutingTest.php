<?php

namespace Tests\Feature\Routing;

use App\Models\User;
use App\Modules\Directory\Models\Office;
use App\Modules\Documents\Document;
use App\Modules\Identity\StaffRole;
use App\Modules\Routing\Transfer;
use Database\Seeders\DocumentRegisterSeeder;
use Database\Seeders\OfficeDirectorySeeder;
use Database\Seeders\ReturnReasonSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DocumentRoutingTest extends TestCase
{
    use RefreshDatabase;

    private User $mayor;

    private User $accounting;

    private User $assessor;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([OfficeDirectorySeeder::class, DocumentRegisterSeeder::class, ReturnReasonSeeder::class]);
        [$this->mayor, $this->accounting, $this->assessor] = array_map(
            fn (string $code): User => User::factory()->create(['office_id' => Office::query()->where('code', $code)->value('id')]),
            ['MO', 'ACCTG', 'ASSR'],
        );
    }

    public function test_custody_moves_only_when_the_destination_receives(): void
    {
        $document = $this->register(['assigned_to' => $this->mayor->id]);
        $due = $document->due_on;
        $this->actingAs($this->accounting)->get(route('documents.show', $document))->assertNotFound();

        $this->forward($this->mayor, $document, $this->accounting, 'Please check')->assertRedirect(route('documents.show', $document));
        $document->refresh();
        $this->assertSame('in_transit', $document->custody_status);
        $this->assertSame($this->mayor->office_id, $document->holding_office_id);
        $this->assertNull($document->assigned_to);

        // While it is on the way nobody can correct, forward or complete it.
        $this->actingAs($this->mayor)->get(route('documents.edit', $document))->assertForbidden();
        $this->forward($this->mayor, $document, $this->assessor)->assertForbidden();
        $this->route($this->mayor, $document, 'complete', ['outcome' => 'closed'])->assertForbidden();
        $this->route($this->mayor, $document, 'receive')->assertForbidden();

        $this->route($this->accounting, $document, 'receive')->assertRedirect();
        $document->refresh();
        $this->assertSame('on_hand', $document->custody_status);
        $this->assertSame($this->accounting->office_id, $document->holding_office_id);
        $this->assertSame($due, $document->due_on);
        $this->assertDatabaseHas('transfers', ['status' => 'received', 'resolved_by' => $this->accounting->id, 'open_document_id' => null]);

        // The sender keeps the history but can no longer act.
        $this->actingAs($this->mayor)->get(route('documents.show', $document))->assertInertia(fn (Assert $page) => $page
            ->where('routing.actions', [])
            ->where('events', fn ($events) => $events->pluck('action')->all() === ['received', 'forwarded', 'registered'])
            ->where('events.0.actor', $this->accounting->name)
            ->where('events.1.to', 'Accounting Office')
            ->where('events.1.note', 'Please check')
            ->where('events.1.changes.0', ['field' => 'assigned_to', 'before' => $this->mayor->name, 'after' => null]));
    }

    public function test_a_voucher_is_returned_corrected_and_sent_again(): void
    {
        $document = $this->register();
        $this->forward($this->mayor, $document, $this->accounting);
        $missing = $this->reason('missing_obligation_request');

        $this->route($this->accounting, $document, 'return', ['reasons' => []], json: true)->assertJsonValidationErrors('reasons');
        $this->route($this->accounting, $document, 'return', [
            'reasons' => [$missing, $this->reason('missing_receipt')], 'note' => 'Attach both',
        ])->assertRedirect();
        $this->assertSame('return_pending', $document->fresh()->custody_status);
        $this->assertSame($this->mayor->office_id, $document->fresh()->holding_office_id);

        // Renaming a reason later must not rewrite what the sender was told.
        DB::table('return_reasons')->where('id', $missing)->update(['name' => 'Renamed']);
        $this->actingAs($this->mayor)->get(route('documents.show', $document))->assertInertia(fn (Assert $page) => $page
            ->where('routing.actions', ['acknowledge'])
            ->where('routing.transfer.note', 'Attach both')
            ->where('routing.transfer.reasons', ['Missing Obligation Request', 'Missing receipt']));

        $this->forward($this->mayor, $document, $this->accounting)->assertForbidden();
        $this->route($this->accounting, $document, 'acknowledge')->assertForbidden();
        $this->route($this->mayor, $document, 'acknowledge')->assertRedirect();
        $this->assertSame('on_hand', $document->fresh()->custody_status);

        $this->forward($this->mayor, $document, $this->accounting)->assertRedirect();
        $this->route($this->accounting, $document, 'receive')->assertRedirect();
        $this->assertSame(['returned', 'received'], Transfer::query()->orderBy('id')->pluck('status')->all());
        $this->assertSame($this->accounting->office_id, $document->fresh()->holding_office_id);
    }

    public function test_a_problem_found_after_receipt_is_returned_to_the_sender(): void
    {
        $document = $this->register();
        $this->actingAs($this->mayor)->get(route('documents.show', $document))
            ->assertInertia(fn (Assert $page) => $page->where('routing.actions', ['forward', 'complete']));
        $this->route($this->mayor, $document, 'return', ['reasons' => [$this->reason('missing_receipt')]])->assertForbidden();

        $this->forward($this->mayor, $document, $this->accounting);
        $this->route($this->accounting, $document, 'receive');
        $this->actingAs($this->accounting)->patch(route('documents.assign', $document), [
            'version' => $document->fresh()->version, 'assigned_to' => $this->accounting->id,
        ])->assertRedirect();
        $this->actingAs($this->accounting)->get(route('documents.show', $document))->assertInertia(fn (Assert $page) => $page
            ->where('routing.actions', ['forward', 'return', 'complete'])
            ->where('routing.return_to', $this->mayor->office()->value('name'))
            ->where('routing.transfer', null)
            ->has('routing.reasons', 4));

        $this->route($this->mayor, $document, 'return', ['reasons' => [$this->reason('missing_receipt')]])->assertForbidden();
        $this->route($this->accounting, $document, 'return', ['reasons' => []], json: true)->assertJsonValidationErrors('reasons');
        $this->route($this->accounting, $document, 'return', [
            'reasons' => [$this->reason('missing_receipt')], 'note' => 'Found while checking',
        ])->assertRedirect(route('documents.show', $document));

        // Accounting stays responsible until the Mayor's Office has the paper.
        $document->refresh();
        $this->assertSame('return_pending', $document->custody_status);
        $this->assertSame($this->accounting->office_id, $document->holding_office_id);
        $this->assertNull($document->assigned_to);
        $this->assertDatabaseCount('transfers', 1);
        $this->assertDatabaseHas('transfers', [
            'status' => 'return_pending', 'returned_by' => $this->accounting->id, 'resolved_by' => null, 'open_document_id' => $document->id,
        ]);
        $this->assertQueues($this->mayor, toReceive: [$document->id], onHand: [], sent: []);
        $this->assertQueues($this->accounting, toReceive: [], onHand: [], sent: [$document->id]);
        $this->forward($this->accounting, $document, $this->assessor)->assertForbidden();
        $this->route($this->accounting, $document, 'acknowledge')->assertForbidden();

        $this->route($this->mayor, $document, 'acknowledge')->assertRedirect();
        $document->refresh();
        $this->assertSame(['on_hand', $this->mayor->office_id], [$document->custody_status, $document->holding_office_id]);
        $this->actingAs($this->accounting)->get(route('documents.show', $document))->assertInertia(fn (Assert $page) => $page
            ->where('routing.actions', [])
            ->where('events', fn ($events) => $events->pluck('action')->all()
                === ['return_confirmed', 'returned', 'assigned', 'received', 'forwarded', 'registered'])
            ->where('events.1.reasons', ['Missing receipt'])
            ->where('events.1.note', 'Found while checking')
            ->where('events.1.changes.0', ['field' => 'assigned_to', 'before' => $this->accounting->name, 'after' => null]));

        $this->forward($this->mayor, $document, $this->accounting)->assertRedirect();
        $this->route($this->accounting, $document, 'receive')->assertRedirect();
        $this->assertSame(['returned', 'received'], Transfer::query()->orderBy('id')->pluck('status')->all());
    }

    public function test_late_returns_retrace_the_route_one_office_at_a_time(): void
    {
        $document = $this->register();
        $reasons = ['reasons' => [$this->reason('missing_receipt')]];
        $this->forward($this->mayor, $document, $this->accounting);
        $this->route($this->accounting, $document, 'receive');
        $this->forward($this->accounting, $document, $this->assessor);
        $this->route($this->assessor, $document, 'receive');

        $this->route($this->assessor, $document, 'return', $reasons)->assertRedirect();
        $this->route($this->mayor, $document, 'acknowledge')->assertForbidden();
        $this->route($this->accounting, $document, 'acknowledge')->assertRedirect();
        $this->assertSame($this->accounting->office_id, $document->fresh()->holding_office_id);

        $this->route($this->accounting, $document, 'return', $reasons)->assertRedirect();
        $this->route($this->mayor, $document, 'acknowledge')->assertRedirect();
        $this->assertSame($this->mayor->office_id, $document->fresh()->holding_office_id);
        $this->route($this->mayor, $document, 'return', $reasons)->assertForbidden();
    }

    public function test_a_retired_sender_cannot_get_a_return_and_a_waiting_sender_cannot_be_retired(): void
    {
        $document = $this->register();
        $this->forward($this->mayor, $document, $this->accounting);
        $this->route($this->accounting, $document, 'receive');
        $office = Office::query()->whereKey($this->mayor->office_id);
        $reasons = ['reasons' => [$this->reason('missing_receipt')]];

        $office->update(['is_active' => false]);
        $this->actingAs($this->accounting)->get(route('documents.show', $document))
            ->assertInertia(fn (Assert $page) => $page->where('routing.actions', ['forward', 'complete']));
        $this->route($this->accounting, $document, 'return', $reasons)->assertForbidden();

        $office->update(['is_active' => true]);
        $this->route($this->accounting, $document, 'return', $reasons)->assertRedirect();
        $this->mayor->forceFill(['is_active' => false])->save();
        $this->actingAs(User::factory()->create(['role' => StaffRole::SystemAdmin, 'office_id' => null]))
            ->patchJson(route('directory.offices.update', $this->mayor->office_id), ['name' => 'Office', 'is_active' => false])
            ->assertJsonValidationErrors(['is_active' => 'open documents (1)']);
    }

    public function test_offices_only_use_common_reasons_and_their_own(): void
    {
        $document = $this->register();
        $this->forward($this->mayor, $document, $this->assessor);

        $this->actingAs($this->assessor)->get(route('documents.show', $document))
            ->assertInertia(fn (Assert $page) => $page->has('routing.reasons', 3));
        $this->route($this->assessor, $document, 'return', ['reasons' => [$this->reason('missing_obligation_request')]], json: true)
            ->assertJsonValidationErrors('reasons');
        $this->assertDatabaseCount('transfer_reasons', 0);
        $this->assertSame('in_transit', $document->fresh()->custody_status);
    }

    public function test_recall_returns_custody_and_ends_the_destinations_access(): void
    {
        $document = $this->register();
        $this->forward($this->mayor, $document, $this->accounting);
        $stale = $document->fresh()->version;
        $this->route($this->accounting, $document, 'recall')->assertForbidden();
        $this->route($this->mayor, $document, 'recall')->assertRedirect();
        $this->assertSame('on_hand', $document->fresh()->custody_status);

        $this->actingAs($this->accounting)->get(route('documents.show', $document))->assertNotFound();
        $this->get(route('documents.index'))->assertInertia(fn (Assert $page) => $page->has('documents.data', 0));

        // Accounting still had the page open. It gets an explanation and nothing changes.
        $this->post(route('routing.store', [$document, 'receive']), ['version' => $stale])->assertRedirect(route('documents.index'));
        $this->get(route('documents.index'))->assertInertia(fn (Assert $page) => $page
            ->where('status', 'The sending office recalled that document, so nothing was changed.'));

        // An old page cannot act on a later transfer of the same document.
        $this->forward($this->mayor, $document, $this->accounting);
        $this->actingAs($this->accounting)->postJson(route('routing.store', [$document, 'receive']), ['version' => $stale])
            ->assertJsonValidationErrors('version');
        $this->assertSame('in_transit', $document->fresh()->custody_status);
    }

    public function test_completion_closes_the_record(): void
    {
        $document = $this->register(['received_on' => '2026-01-05']);
        $this->route($this->mayor, $document, 'complete', [], json: true)->assertJsonValidationErrors('outcome');
        $this->route($this->mayor, $document, 'complete', ['outcome' => 'released', 'note' => 'Claimed by client'])->assertRedirect();

        $document->refresh();
        $this->assertSame(['completed', 'released'], [$document->custody_status, $document->final_outcome]);
        $this->assertNotNull($document->completed_at);
        $this->actingAs($this->mayor)->get(route('documents.show', $document))->assertInertia(fn (Assert $page) => $page
            ->where('routing.actions', [])->where('document.overdue', false)
            ->where('can', ['correct' => false, 'adjust_due_date' => false]));
        $this->forward($this->mayor, $document, $this->accounting)->assertForbidden();
    }

    public function test_only_the_responsible_office_can_act_and_destinations_are_checked(): void
    {
        $document = $this->register();
        $system = User::factory()->create(['role' => StaffRole::SystemAdmin, 'office_id' => null]);
        $this->forward($system, $document, $this->accounting)->assertForbidden();
        $this->forward($this->assessor, $document, $this->accounting)->assertNotFound();

        $this->forward($this->mayor, $document, $this->mayor, json: true)->assertJsonValidationErrors('office_id');
        Office::query()->whereKey($this->assessor->office_id)->update(['is_active' => false]);
        $this->forward($this->mayor, $document, $this->assessor, json: true)->assertJsonValidationErrors('office_id');
        $this->actingAs($this->mayor)->post("/documents/{$document->id}/routing/approve", ['version' => 1])->assertNotFound();
        $this->assertDatabaseCount('transfers', 0);
    }

    public function test_queues_show_each_office_its_own_next_steps(): void
    {
        $sent = $this->register();
        $kept = $this->register();
        $this->forward($this->mayor, $sent, $this->accounting);

        $this->assertQueues($this->mayor, toReceive: [], onHand: [$kept->id], sent: [$sent->id]);
        $this->assertQueues($this->accounting, toReceive: [$sent->id], onHand: [], sent: []);
        $this->assertQueues($this->assessor, toReceive: [], onHand: [], sent: []);

        $this->route($this->accounting, $sent, 'return', ['reasons' => [$this->reason('missing_receipt')]]);
        $this->assertQueues($this->mayor, toReceive: [$sent->id], onHand: [$kept->id], sent: []);
        $this->assertQueues($this->accounting, toReceive: [], onHand: [], sent: [$sent->id]);
    }

    public function test_the_database_allows_one_open_transfer_and_failed_history_rolls_everything_back(): void
    {
        $document = $this->register();
        DB::unprepared("CREATE TRIGGER reject_event BEFORE INSERT ON document_events BEGIN SELECT RAISE(ABORT, 'forced event failure'); END");
        $this->forward($this->mayor, $document, $this->accounting)->assertServerError();
        $this->assertDatabaseCount('transfers', 0);
        $this->assertSame(['on_hand', 1], [$document->fresh()->custody_status, $document->fresh()->version]);
        DB::unprepared('DROP TRIGGER reject_event');

        $this->forward($this->mayor, $document, $this->accounting)->assertRedirect();
        $copy = (array) DB::table('transfers')->first(['document_id', 'from_office_id', 'to_office_id', 'sent_by', 'sent_at']);
        $this->expectException(QueryException::class);
        DB::table('transfers')->insert($copy);
    }

    public function test_an_office_expecting_a_document_cannot_be_retired(): void
    {
        $document = $this->register();
        $this->forward($this->mayor, $document, $this->accounting);
        $this->accounting->forceFill(['is_active' => false])->save();
        $system = User::factory()->create(['role' => StaffRole::SystemAdmin, 'office_id' => null]);

        $this->actingAs($system)->patchJson(route('directory.offices.update', $this->accounting->office_id), [
            'name' => 'Accounting Office', 'is_active' => false,
        ])->assertJsonValidationErrors('is_active');
    }

    public function test_system_admin_manages_return_reasons(): void
    {
        $this->actingAs(User::factory()->create(['role' => StaffRole::SystemAdmin, 'office_id' => null]));
        $url = route('configuration.reasons.store');
        $this->postJson($url, ['name' => 'Missing receipt'])->assertJsonValidationErrors('name');
        $this->post($url, ['name' => 'Missing receipt', 'office_id' => $this->assessor->office_id])->assertRedirect();
        $this->assertDatabaseHas('return_reasons', ['name' => 'Missing receipt', 'office_id' => $this->assessor->office_id]);

        $common = DB::table('return_reasons')->whereNull('office_id')->orderBy('id')->get();
        foreach ($common as $index => $reason) {
            $response = $this->patchJson(route('configuration.reasons.update', $reason->id), ['name' => $reason->name, 'is_active' => false]);
            $index < 2 ? $response->assertRedirect() : $response->assertJsonValidationErrors('is_active');
        }

        $this->actingAs($this->mayor)->post($url, ['name' => 'Other'])->assertForbidden();
    }

    private function assertQueues(User $user, array $toReceive, array $onHand, array $sent): void
    {
        $this->actingAs($user);
        foreach (['to_receive' => $toReceive, 'on_hand' => $onHand, 'sent' => $sent] as $view => $expected) {
            $this->get(route('documents.index', ['view' => $view]))->assertInertia(fn (Assert $page) => $page
                ->where('documents.data', fn ($documents) => $documents->pluck('id')->all() === $expected)
                ->where('to_receive', count($toReceive)));
        }
    }

    private function forward(User $user, Document $document, User $to, ?string $note = null, bool $json = false): TestResponse
    {
        return $this->route($user, $document, 'forward', ['office_id' => $to->office_id, 'note' => $note], $json);
    }

    private function route(User $user, Document $document, string $action, array $data = [], bool $json = false): TestResponse
    {
        return $this->actingAs($user)->{$json ? 'postJson' : 'post'}(route('routing.store', [$document, $action]), [
            'version' => $document->fresh()->version, ...$data,
        ]);
    }

    private function reason(string $code): int
    {
        return (int) DB::table('return_reasons')->where('code', $code)->value('id');
    }

    private function register(array $overrides = []): Document
    {
        $this->actingAs($this->mayor)->post(route('documents.store'), [
            'submission_key' => (string) Str::uuid(),
            'received_on' => '2026-12-10',
            'origin' => 'internal',
            'subject' => 'Disbursement voucher',
            'priority' => 'normal',
            'document_type_id' => DB::table('document_types')->where('code', 'other')->value('id'),
            'processing_category_id' => DB::table('processing_categories')->where('code', 'simple')->value('id'),
            ...$overrides,
        ])->assertRedirect();

        return Document::query()->latest('id')->firstOrFail();
    }
}
