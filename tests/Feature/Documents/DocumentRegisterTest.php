<?php

namespace Tests\Feature\Documents;

use App\Models\User;
use App\Modules\Directory\Models\Office;
use App\Modules\Documents\Document;
use App\Modules\Identity\StaffRole;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Carbon\CarbonImmutable;
use Database\Seeders\DocumentRegisterSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DocumentRegisterTest extends TestCase
{
    use RefreshDatabase;

    public function test_register_previews_and_persists_working_day_deadlines_and_initial_custody(): void
    {
        // The local date is already Tuesday even though UTC is still Monday.
        $this->travelTo(CarbonImmutable::parse('2027-01-04 17:30:00', 'UTC'));
        $this->seed(DocumentRegisterSeeder::class);
        $this->artisan('tracker:holiday', ['date' => '2027-01-04', 'name' => 'Test non-working day'])->assertSuccessful();
        $staff = User::factory()->create();
        $payload = $this->intake(['received_on' => '2027-01-01', 'priority' => 'urgent']);

        $this->actingAs($staff)->getJson(route('documents.preview', [
            'received_on' => $payload['received_on'],
            'processing_category_id' => $payload['processing_category_id'],
        ]))->assertOk()->assertExactJson(['due_on' => '2027-01-07']);

        $this->post(route('documents.store'), $payload)->assertRedirect();
        $document = Document::query()->sole();
        $this->assertSame('CORTES-2027-000001', $document->tracking_number);
        $this->assertSame($staff->office_id, $document->holding_office_id);
        $this->assertSame($staff->office_id, $document->origin_office_id);
        $this->assertSame('on_hand', $document->custody_status);
        $this->assertSame('2027-01-07', $document->due_on);
        $this->assertSame($document->due_on, $document->original_due_on);
        $this->assertDatabaseHas('document_events', ['document_id' => $document->id, 'actor_id' => $staff->id, 'action' => 'registered']);

        $this->artisan('tracker:holiday', ['date' => '2027-01-06', 'name' => 'Later calendar adjustment'])->assertSuccessful();
        $this->assertSame('2027-01-07', $document->fresh()->due_on);
    }

    public function test_retry_returns_the_original_record_without_consuming_a_number(): void
    {
        $this->seed(DocumentRegisterSeeder::class);
        $staff = User::factory()->create();
        $payload = $this->intake();

        $this->actingAs($staff)->post(route('documents.store'), $payload)->assertRedirect();
        $first = Document::query()->sole();
        $this->post(route('documents.store'), $payload)->assertRedirect(route('documents.show', $first));
        $this->assertDatabaseCount('document_events', 1);
        $this->assertDatabaseHas('tracking_counters', ['last_number' => 1]);
        $this->postJson(route('documents.store'), [...$payload, 'subject' => 'Changed subject'])
            ->assertUnprocessable()->assertJsonValidationErrors('submission_key');

        $this->post(route('documents.store'), $this->intake())->assertRedirect();
        $this->assertDatabaseCount('documents', 2);
        $this->assertDatabaseHas('tracking_counters', ['last_number' => 2]);
    }

    public function test_staff_can_only_find_open_and_print_their_own_offices_documents(): void
    {
        config(['documents.qr_base_url' => 'https://tracker.example.test']);
        $this->seed(DocumentRegisterSeeder::class);
        $staff = User::factory()->create();
        $otherOffice = Office::query()->create(['code' => 'ASSR', 'name' => 'Assessor']);
        $outsider = User::factory()->create(['office_id' => $otherOffice->id]);
        $this->actingAs($staff)->post(route('documents.store'), $this->intake(['legacy_reference' => 'LEGACY-77']));
        $doc = Document::query()->sole();
        $scan = route('documents.scan', $doc->qr_token);

        $this->get(route('documents.index', ['search' => 'legacy-77']))->assertInertia(fn (Assert $page) => $page
            ->component('documents/index')->has('documents.data', 1)->where('documents.data.0.id', $doc->id));
        $this->get($scan)->assertRedirect(route('documents.show', $doc));

        $writer = new Writer(new ImageRenderer(new RendererStyle(320, 4), new SvgImageBackEnd));
        $expectedQr = 'data:image/svg+xml;base64,'.base64_encode($writer->writeString('https://tracker.example.test/q/'.$doc->qr_token));
        $this->get(route('documents.label', $doc))->assertInertia(fn (Assert $page) => $page
            ->component('documents/label')->where('tracking_number', $doc->tracking_number)->where('qr_image', $expectedQr)
            ->missing('subject')->missing('sender'));

        $this->actingAs($outsider)->get(route('documents.index', ['search' => 'legacy-77']))
            ->assertInertia(fn (Assert $page) => $page->has('documents.data', 0)->where('documents.total', 0));
        $this->get(route('documents.show', $doc))->assertNotFound();
        $this->get(route('documents.label', $doc))->assertNotFound();
        $this->get($scan)->assertNotFound();
        $this->postJson(route('documents.store'), $this->intake(['office_id' => $staff->office_id]))->assertForbidden();
        $this->post(route('logout'));
        $this->get($scan)->assertRedirect(route('login'));
    }

    public function test_logging_on_behalf_of_an_office_is_attributed_and_validates_the_assignment(): void
    {
        $this->seed(DocumentRegisterSeeder::class);
        $admin = User::factory()->create(['role' => StaffRole::SystemAdmin, 'office_id' => null]);
        $other = User::factory()->create();
        $assessor = Office::query()->create(['code' => 'ASSR', 'name' => 'Assessor']);
        $section = $assessor->sections()->create(['code' => 'RECORDS', 'name' => 'Records']);
        $assignee = User::factory()->create(['office_id' => $assessor->id]);
        $intake = $this->intake(['office_id' => $assessor->id, 'section_id' => $section->id]);

        $this->actingAs($admin)->postJson(route('documents.store'), [...$intake, 'assigned_to' => $other->id])
            ->assertUnprocessable()->assertJsonValidationErrors('assigned_to');
        $this->post(route('documents.store'), [...$intake, 'assigned_to' => $assignee->id])->assertRedirect();
        $doc = Document::query()->sole();
        $this->assertSame($assessor->id, $doc->origin_office_id);
        $this->assertSame($admin->id, $doc->registered_by);
        $this->assertSame($section->id, $doc->section_id);
        $this->assertSame($assignee->id, $doc->assigned_to);
    }

    public function test_an_authorized_first_time_sign_in_returns_to_the_scanned_document(): void
    {
        $this->seed(DocumentRegisterSeeder::class);
        $staff = User::factory()->create();
        $firstTime = User::factory()->create([
            'office_id' => $staff->office_id,
            'password' => 'temporary-qa-password',
            'must_change_password' => true,
        ]);
        $this->actingAs($staff)->post(route('documents.store'), $this->intake())->assertRedirect();
        $document = Document::query()->sole();
        $scan = route('documents.scan', $document->qr_token);

        $this->post(route('logout'));
        $this->get($scan)->assertRedirect(route('login'));
        $this->post(route('login.store'), [
            'username' => $firstTime->username,
            'password' => 'temporary-qa-password',
        ])->assertRedirect($scan);
        $this->get($scan)->assertRedirect(route('password.initial.edit'));
        $this->put(route('password.initial.update'), [
            'password' => 'Permanent-qa-password',
            'password_confirmation' => 'Permanent-qa-password',
        ])->assertRedirect($scan);
        $this->get($scan)->assertRedirect(route('documents.show', $document));
    }

    public function test_an_event_failure_rolls_back_the_document_and_its_number(): void
    {
        $this->seed(DocumentRegisterSeeder::class);
        $staff = User::factory()->create();
        DB::unprepared("CREATE TRIGGER reject_registration BEFORE INSERT ON document_events BEGIN SELECT RAISE(ABORT, 'forced event failure'); END");
        $this->withoutExceptionHandling();

        try {
            $this->actingAs($staff)->post(route('documents.store'), $this->intake());
            $this->fail('Expected the document event write to fail.');
        } catch (QueryException $exception) {
            $this->assertStringContainsString('forced event failure', $exception->getMessage());
        }

        $this->assertDatabaseCount('documents', 0);
        $this->assertDatabaseCount('tracking_counters', 0);
    }

    private function intake(array $overrides = []): array
    {
        return [
            'submission_key' => (string) Str::uuid(),
            'received_on' => '2026-12-10',
            'origin' => 'incoming',
            'sender' => 'Example sender',
            'subject' => 'Incoming document',
            'priority' => 'normal',
            'document_type_id' => DB::table('document_types')->where('code', 'incoming_letter')->value('id'),
            'processing_category_id' => DB::table('processing_categories')->where('code', 'simple')->value('id'),
            ...$overrides,
        ];
    }
}
