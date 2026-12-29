<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Directory\Models\Office;
use App\Modules\Documents\AssignDocument;
use App\Modules\Documents\Document;
use App\Modules\Documents\DocumentQueues;
use App\Modules\Identity\StaffRole;
use App\Modules\Routing\RouteDocument;
use Carbon\CarbonImmutable;
use Database\Seeders\DocumentRegisterSeeder;
use Database\Seeders\OfficeDirectorySeeder;
use Database\Seeders\ReturnReasonSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    private const LATE = '2026-12-10';

    private const TODAY = '2026-12-15';

    private const SOON = '2026-12-18';

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(CarbonImmutable::parse(self::TODAY.' 09:00', 'Asia/Manila'));
        $this->seed([OfficeDirectorySeeder::class, DocumentRegisterSeeder::class, ReturnReasonSeeder::class]);
    }

    public function test_guests_are_redirected_to_the_login_page(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    public function test_a_new_office_starts_with_an_empty_dashboard(): void
    {
        $this->actingAs($this->staff('PNP'))->get(route('dashboard'))->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('dashboard/office')
            ->where('office', 'PNP Cortes')->where('today', self::TODAY)
            ->where('counts', fn ($counts) => $counts->sum('total') === 0 && $counts->sum('overdue') === 0)
            ->where('needs_action', ['total' => 0, 'documents' => []])
            ->where('elsewhere', [])->where('types', [])->where('sections', [])
            ->where('people', null)->where('accounts', null));
    }

    public function test_every_number_matches_the_register_list_it_opens(): void
    {
        [$mayor, $accounting, $assessor] = $this->busyMunicipality();

        foreach ([$mayor, $accounting, $assessor] as $user) {
            $dashboard = $this->dashboard($user);
            foreach ($dashboard['counts'] as $count) {
                $this->assertSame($this->register($user, ['view' => $count['view']]), $count['total'], "{$user->office->code} {$count['view']}");
            }
            $this->assertSame($this->register($user, ['view' => 'needs_action']), $dashboard['needs_action']['total']);
            foreach ($dashboard['elsewhere'] as $row) {
                $this->assertSame($this->register($user, ['view' => 'elsewhere', 'office' => $row['id']]), $row['total']);
            }
            foreach ($dashboard['types'] as $row) {
                $this->assertSame($this->register($user, ['view' => 'on_hand', 'type' => $row['id']]), $row['total']);
            }

            // Each unfinished document is in exactly one place, and late ones are ours or another office's.
            $counts = array_column($dashboard['counts'], null, 'view');
            $elsewhere = $this->register($user, ['view' => 'elsewhere']);
            $this->assertSame(array_sum(array_column($dashboard['elsewhere'], 'total')), $elsewhere);
            $unfinished = $this->visible($user)->whereNull('completed_at');
            $this->assertSame(
                $unfinished->count(),
                $counts['to_receive']['total'] + $counts['on_hand']['total'] + $counts['sent']['total'] + $elsewhere,
            );
            $this->assertSame($counts['overdue']['total'], $counts['to_receive']['overdue'] + $counts['on_hand']['overdue'] + $counts['sent']['overdue']);
            $this->assertSame($this->register($user, ['view' => 'late_elsewhere']), array_sum(array_column($dashboard['elsewhere'], 'overdue')));
            $this->assertSame(
                $unfinished->where('due_on', '<', self::TODAY)->count(),
                $counts['overdue']['total'] + $this->register($user, ['view' => 'late_elsewhere']),
            );
        }

        // Not vacuous: every list has something in it for at least one of these offices.
        $this->assertSame([2, 1, 3, 1, 3], array_column($this->dashboard($mayor)['counts'], 'total'));
        $this->assertSame([['Accounting Office', 1, 1], ["Municipal Assessor's Office", 1, 0]], array_map(
            fn (array $row): array => [$row['name'], $row['total'], $row['overdue']], $this->dashboard($mayor)['elsewhere'],
        ));
    }

    public function test_the_action_list_leads_with_own_work_and_explains_each_document(): void
    {
        $mayor = $this->staff('MO');
        $colleague = $this->staff('MO', ['name' => 'Jackie']);
        $accounting = $this->staff('ACCTG');

        $untaken = $this->document($mayor, self::SOON);
        $urgent = $this->document($mayor, self::SOON, ['priority' => 'urgent']);
        $late = $this->document($mayor, self::LATE);
        $returned = $this->document($mayor, self::TODAY);
        $this->route($mayor, $returned, 'forward', ['office_id' => $accounting->office_id]);
        $this->route($accounting, $returned, 'return', ['reasons' => [
            $this->reason('missing_receipt'), $this->reason('missing_obligation_request'),
        ], 'note' => 'Attach both']);
        $incoming = $this->document($accounting, self::TODAY);
        $this->route($accounting, $incoming, 'forward', ['office_id' => $mayor->office_id, 'note' => 'For signature']);
        $mine = $this->document($mayor, self::SOON);
        $this->assign($colleague, $mine, $mayor, 'Missing tax declaration');
        $this->document($mayor, self::LATE, ['assigned_to' => $colleague->id]);

        $list = $this->dashboard($mayor)['needs_action'];
        $this->assertSame(6, $list['total']);
        $this->assertSame(
            [[$mine->id, 'mine'], [$late->id, 'unassigned'], [$urgent->id, 'unassigned'], [$returned->id, 'confirm_return'],
                [$incoming->id, 'receive'], [$untaken->id, 'unassigned']],
            array_map(fn (array $row): array => [$row['id'], $row['step']], $list['documents']),
        );
        [$first, , , $fourth, $fifth, $last] = array_column($list['documents'], 'source');
        $this->assertSame(['assigned', 'Jackie', 'Missing tax declaration'], [$first['kind'], $first['name'], $first['detail']]);
        $this->assertSame(['returned', 'Accounting Office', 'Missing receipt, Missing Obligation Request. Attach both'],
            [$fourth['kind'], $fourth['name'], $fourth['detail']]);
        $this->assertSame(['sent', 'Accounting Office', 'For signature'], [$fifth['kind'], $fifth['name'], $fifth['detail']]);
        $this->assertNull($last);

        // What to fix stays visible after the return is confirmed. The register lists the same order.
        $this->route($mayor, $returned, 'acknowledge');
        $source = array_column($this->dashboard($mayor)['needs_action']['documents'], 'source', 'id')[$returned->id];
        $this->assertSame(['returned', 'Accounting Office'], [$source['kind'], $source['name']]);
        $this->get(route('documents.index', ['view' => 'needs_action']))->assertInertia(fn (Assert $page) => $page
            ->where('documents.data.0.id', $mine->id)->where('documents.data.1.id', $late->id));
    }

    public function test_an_earlier_offices_assignment_note_is_not_shown(): void
    {
        [$mayor, $accounting] = [$this->staff('MO'), $this->staff('ACCTG')];
        $document = $this->document($mayor, self::SOON);
        $this->assign($mayor, $document, $this->staff('MO'), 'Private to the first office');
        $this->route($mayor, $document, 'forward', ['office_id' => $accounting->office_id]);
        $this->route($accounting, $document, 'receive');

        $row = $this->dashboard($accounting)['needs_action']['documents'][0];
        $this->assertSame(['unassigned', 'received', null], [$row['step'], $row['source']['kind'], $row['source']['detail']]);
    }

    public function test_untaken_work_and_section_totals_follow_sections(): void
    {
        $office = Office::query()->where('code', 'ASSR')->sole();
        [$records, $mapping] = array_map(fn (string $code): int => $office->sections()->where('code', $code)->value('id'), ['RECORDS', 'TAX-MAPPING']);
        $mapper = $this->staff('ASSR', ['section_id' => $mapping]);
        $clerk = $this->staff('ASSR', ['section_id' => $records]);
        $head = $this->staff('ASSR', ['role' => StaffRole::OfficeAdmin]);

        $forMapping = $this->document($clerk, self::SOON, ['section_id' => $mapping]);
        $anyone = $this->document($clerk, self::SOON);
        $taken = $this->document($clerk, self::LATE, ['assigned_to' => $mapper->id]);

        $ids = fn (User $user): array => array_column($this->dashboard($user)['needs_action']['documents'], 'id');
        $this->assertSame([$taken->id, $forMapping->id, $anyone->id], $ids($mapper));
        $this->assertSame([$anyone->id], $ids($clerk));
        $this->assertSame([$forMapping->id, $anyone->id], $ids($head));

        // A document assigned to someone counts under that person's section when it has none of its own.
        $sections = $this->dashboard($mapper)['sections'];
        $this->assertCount(6, $sections);
        $byId = array_column($sections, null, 'id');
        $this->assertSame([2, 1, true], [$byId[$mapping]['total'], $byId[$mapping]['overdue'], $byId[$mapping]['yours']]);
        $this->assertSame([0, false], [$byId[$records]['total'], $byId[$records]['yours']]);
        $this->assertSame([1, null], [$byId[0]['total'], $byId[0]['name']]);
        foreach ($sections as $section) {
            $this->assertSame($this->register($mapper, ['view' => 'on_hand', 'section' => $section['id']]), $section['total']);
        }
    }

    public function test_an_office_admin_also_sees_workload_and_accounts(): void
    {
        $admin = $this->staff('ACCTG', ['name' => 'Admin', 'role' => StaffRole::OfficeAdmin]);
        $busy = $this->staff('ACCTG', ['name' => 'Busy']);
        $free = $this->staff('ACCTG', ['name' => 'Free', 'must_change_password' => true]);
        $locked = $this->staff('ACCTG', ['name' => 'Locked', 'locked_until' => now()->addMinutes(10)]);
        $moved = $this->staff('ACCTG', ['name' => 'Moved']);
        $this->staff('MO', ['must_change_password' => true]);
        foreach ([[self::LATE, $busy], [self::SOON, $busy], [self::SOON, $moved], [self::SOON, null]] as [$due, $person]) {
            $this->document($admin, $due, ['assigned_to' => $person?->id]);
        }
        $moved->forceFill(['office_id' => Office::query()->where('code', 'MO')->value('id')])->save();

        $dashboard = $this->dashboard($admin);
        $this->assertSame(['total' => 1, 'overdue' => 0], $dashboard['people']['unassigned']);
        $this->assertSame(
            [['Busy', false, 2, 1], ['Moved', true, 1, 0], ['Admin', false, 0, 0], ['Free', false, 0, 0], ['Locked', false, 0, 0]],
            array_map(fn (array $row): array => [$row['name'], $row['left'], $row['total'], $row['overdue']], $dashboard['people']['staff']),
        );
        foreach ($dashboard['people']['staff'] as $person) {
            $this->assertSame($this->register($admin, ['view' => 'on_hand', 'assignee' => $person['id']]), $person['total']);
        }
        $this->assertSame(1, $this->register($admin, ['view' => 'unassigned']));

        $this->assertSame(2, $dashboard['accounts']['total']);
        $this->assertSame([[$locked->id, 'locked'], [$free->id, 'temporary_password']],
            array_map(fn (array $row): array => [$row['id'], $row['problem']], $dashboard['accounts']['accounts']));
        $this->get(route('staff.index', ['needs_help' => 1]))->assertInertia(fn (Assert $page) => $page
            ->where('needs_help', true)->where('accounts.total', 2));

        $this->assertNull($this->dashboard($busy)['people']);
        $this->assertNull($this->dashboard($busy)['accounts']);
    }

    public function test_the_system_admin_sees_every_office_by_the_same_rules(): void
    {
        $users = $this->busyMunicipality();
        $system = $this->systemAdmin();
        $dashboard = $this->dashboard($system, 'dashboard/municipality');

        foreach ($dashboard['counts'] as $count) {
            $this->assertSame($this->register($system, ['view' => $count['view']]), $count['total']);
        }
        $this->assertSame(Document::query()->whereNull('completed_at')->count(),
            $dashboard['counts'][0]['total'] + $dashboard['counts'][1]['total']);

        $rows = array_column($dashboard['offices'], null, 'id');
        $this->assertCount(count($users), $rows);
        foreach ($users as $user) {
            foreach ($this->dashboard($user)['counts'] as $count) {
                if ($count['view'] !== 'mine') {
                    $this->assertSame($count['total'], $rows[$user->office_id][$count['view']], "{$user->office->code} {$count['view']}");
                    $this->assertSame($count['total'], $this->register($system, ['view' => $count['view'], 'office' => $user->office_id]));
                }
            }
        }
        $overdue = array_column($dashboard['offices'], 'overdue');
        $this->assertSame(collect($overdue)->sortDesc()->values()->all(), $overdue);
    }

    public function test_the_system_admin_sees_what_is_left_to_set_up(): void
    {
        $system = $this->systemAdmin();
        $clerk = $this->staff('MO');
        $this->staff('ASSR', ['role' => StaffRole::OfficeAdmin]);
        $this->staff('MTO', ['role' => StaffRole::OfficeAdmin, 'is_active' => false]);
        $unplaced = $this->staff('MO', ['office_id' => null]);
        $waiting = $this->document($clerk, self::SOON);
        $this->route($clerk, $waiting, 'forward', ['office_id' => Office::query()->where('code', 'BUDGET')->value('id')]);

        $dashboard = $this->dashboard($system, 'dashboard/municipality');
        $this->assertTrue($dashboard['setup']['needs_holidays']);
        $this->assertSame(20, $dashboard['office_total']);
        $this->assertCount(19, $dashboard['setup']['offices_without_admin']);
        $this->assertNotContains("Municipal Assessor's Office", $dashboard['setup']['offices_without_admin']);
        $this->assertSame([['id' => $unplaced->id, 'name' => $unplaced->name, 'office' => null, 'problem' => 'no_office']], $dashboard['accounts']['accounts']);

        // Nobody can receive what was sent to an office without an account.
        $budget = collect($dashboard['offices'])->firstWhere('name', 'Budget Office');
        $this->assertSame([1, false], [$budget['to_receive'], $budget['has_staff']]);
        $this->assertStringStartsWith(self::TODAY, $budget['waiting_since']);

        $this->actingAs($system)->post(route('configuration.holidays.store'), ['date' => '2026-12-30', 'name' => 'Rizal Day'])->assertRedirect();
        $dashboard = $this->dashboard($system, 'dashboard/municipality');
        $this->assertFalse($dashboard['setup']['needs_holidays']);
        $this->assertSame([['holiday.created', $system->name, '2026-12-30']],
            array_map(fn (array $row): array => [$row['action'], $row['actor'], $row['target']], $dashboard['changes']));
    }

    public function test_completed_documents_leave_every_work_list(): void
    {
        $clerk = $this->staff('MO');
        $document = $this->document($clerk, self::LATE, ['assigned_to' => $clerk->id]);
        $this->assertSame([0, 1, 1, 0, 1], array_column($this->dashboard($clerk)['counts'], 'total'));

        $this->route($clerk, $document, 'complete', ['outcome' => 'closed']);
        $this->assertSame([0, 0, 0, 0, 0], array_column($this->dashboard($clerk)['counts'], 'total'));
        foreach (DocumentQueues::VIEWS as $view) {
            $this->assertSame($view === 'all' ? 1 : 0, $this->register($clerk, ['view' => $view]), $view);
        }
    }

    public function test_other_offices_documents_stay_private(): void
    {
        $this->busyMunicipality();
        $outsider = $this->staff('PNP', ['role' => StaffRole::OfficeAdmin]);
        $dashboard = $this->dashboard($outsider);

        $this->assertSame(0, array_sum(array_column($dashboard['counts'], 'total')));
        $this->assertSame([], [...$dashboard['needs_action']['documents'], ...$dashboard['elsewhere'], ...$dashboard['types']]);
        $this->assertSame([$outsider->id], array_column($dashboard['people']['staff'], 'id'));
        foreach (DocumentQueues::VIEWS as $view) {
            $this->assertSame(0, $this->register($outsider, ['view' => $view, 'office' => Office::query()->where('code', 'MO')->value('id')]), $view);
        }
        $this->get(route('documents.index'))->assertInertia(fn (Assert $page) => $page->where('offices', []));
    }

    /**
     * Documents in every state across three offices, some of them late.
     *
     * @return array{User, User, User}
     */
    private function busyMunicipality(): array
    {
        [$mayor, $accounting, $assessor] = [$this->staff('MO'), $this->staff('ACCTG'), $this->staff('ASSR')];
        $send = fn (User $from, Document $document, User $to) => $this->route($from, $document, 'forward', ['office_id' => $to->office_id]);

        // On hand at the Mayor's Office: late, assigned, and finished.
        $this->document($mayor, self::LATE);
        $this->document($mayor, self::SOON, ['assigned_to' => $mayor->id]);
        $this->document($mayor, self::SOON, ['document_type_id' => DB::table('document_types')->where('code', 'certification')->value('id')]);
        $this->route($mayor, $this->document($mayor, self::LATE), 'complete', ['outcome' => 'released']);

        // Sent and not yet received, received elsewhere, and passed on again by the office that received it.
        $send($mayor, $this->document($mayor, self::LATE), $accounting);
        $received = $this->document($mayor, self::LATE);
        $send($mayor, $received, $accounting);
        $this->route($accounting, $received, 'receive');
        $passedOn = $this->document($mayor, self::SOON);
        $send($mayor, $passedOn, $accounting);
        $this->route($accounting, $passedOn, 'receive');
        $send($accounting, $passedOn, $assessor);
        $this->route($assessor, $passedOn, 'receive');

        // Coming to the Mayor's Office: sent by the Assessor, and returned late by Accounting after it was received.
        $send($assessor, $this->document($assessor, self::SOON), $mayor);
        $returned = $this->document($mayor, self::LATE);
        $send($mayor, $returned, $accounting);
        $this->route($accounting, $returned, 'receive');
        $this->route($accounting, $returned, 'return', ['reasons' => [$this->reason('missing_receipt')]]);

        // Recalled, so Accounting must not see it.
        $recalled = $this->document($assessor, self::LATE);
        $send($assessor, $recalled, $accounting);
        $this->route($assessor, $recalled, 'recall');

        return [$mayor, $accounting, $assessor];
    }

    private function staff(string $office, array $attributes = []): User
    {
        $user = User::factory()->create(['office_id' => Office::query()->where('code', $office)->value('id')]);
        $user->forceFill($attributes)->save();

        return $user->fresh();
    }

    private function systemAdmin(): User
    {
        return User::factory()->create(['role' => StaffRole::SystemAdmin, 'office_id' => null]);
    }

    private function document(User $by, string $dueOn, array $attributes = []): Document
    {
        static $number = 0;
        $number++;
        $document = new Document;
        $document->forceFill([
            'tracking_number' => sprintf('CORTES-2026-%06d', $number),
            'qr_token' => bin2hex(random_bytes(24)),
            'submission_key' => (string) Str::uuid(),
            'submission_fingerprint' => str_repeat('0', 64),
            'registered_by' => $by->id,
            'origin_office_id' => $by->office_id,
            'holding_office_id' => $by->office_id,
            'document_type_id' => DB::table('document_types')->where('code', 'other')->value('id'),
            'processing_category_id' => DB::table('processing_categories')->value('id'),
            'origin' => 'internal',
            'subject' => "Document {$number}",
            'priority' => 'normal',
            'received_on' => '2026-12-01',
            'original_due_on' => $dueOn,
            'due_on' => $dueOn,
            ...$attributes,
        ])->save();

        return $document->refresh();
    }

    private function route(User $user, Document $document, string $action, array $input = []): void
    {
        app(RouteDocument::class)->execute($user, $document, $action, ['version' => $document->fresh()->version, ...$input]);
    }

    private function assign(User $by, Document $document, User $to, string $note): void
    {
        app(AssignDocument::class)->execute($by, $document, [
            'version' => $document->fresh()->version, 'assigned_to' => $to->id, 'note' => $note,
        ]);
    }

    private function reason(string $code): int
    {
        return (int) DB::table('return_reasons')->where('code', $code)->value('id');
    }

    /** @return array<string, mixed> */
    private function dashboard(User $user, string $component = 'dashboard/office'): array
    {
        $response = $this->actingAs($user)->get(route('dashboard'))->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component($component));

        return json_decode(json_encode($response->inertiaProps(), JSON_THROW_ON_ERROR), true, flags: JSON_THROW_ON_ERROR);
    }

    /** How many documents the register lists for these filters. */
    private function register(User $user, array $filters): int
    {
        return $this->actingAs($user)->get(route('documents.index', $filters))->assertOk()->inertiaProps('documents.total');
    }

    private function visible(User $user)
    {
        $offices = [$user->office_id];

        return Document::query()->where(fn ($query) => $query
            ->whereIn('origin_office_id', $offices)->orWhereIn('holding_office_id', $offices)
            ->orWhereIn('id', DB::table('transfers')->select('document_id')->whereIn('to_office_id', $offices)->where('status', '!=', 'recalled')));
    }
}
