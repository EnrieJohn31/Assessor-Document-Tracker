<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Directory\Models\Office;
use App\Modules\Identity\StaffRole;
use Carbon\CarbonImmutable;
use Database\Seeders\DocumentRegisterSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class TrackerAdministrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_the_system_admin_can_reach_administration(): void
    {
        $this->seed(DocumentRegisterSeeder::class);
        $office = Office::query()->create(['code' => 'ASSR', 'name' => 'Assessor']);
        $section = $office->sections()->create(['code' => 'RECORDS', 'name' => 'Records']);
        $requests = [
            ['get', route('audit.index')],
            ['get', route('directory.manage')],
            ['post', route('directory.offices.store')],
            ['patch', route('directory.offices.update', $office)],
            ['post', route('directory.sections.store', $office)],
            ['patch', route('directory.sections.update', $section)],
            ['get', route('configuration.index')],
            ['post', route('configuration.types.store')],
            ['patch', route('configuration.types.update', 1)],
            ['post', route('configuration.categories.store')],
            ['patch', route('configuration.categories.update', 1)],
            ['post', route('configuration.holidays.store')],
            ['delete', route('configuration.holidays.destroy', '2027-01-01')],
        ];

        foreach ($requests as [$method, $url]) {
            $this->{$method}($url)->assertRedirect(route('login'));
        }
        foreach ([StaffRole::Staff, StaffRole::OfficeAdmin] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]));
            foreach ($requests as [$method, $url]) {
                $this->{$method}($url)->assertForbidden();
            }
        }
        $this->assertDatabaseCount('admin_audit_logs', 0);
    }

    public function test_offices_and_sections_can_be_added_renamed_and_retired(): void
    {
        $this->actingAs($this->admin());
        $this->post(route('directory.offices.store'), ['code' => ' tour ', 'name' => 'Tourism Office'])
            ->assertRedirect(route('directory.manage'));
        $office = Office::query()->where('code', 'TOUR')->sole();
        $this->postJson(route('directory.offices.store'), ['code' => 'TOUR', 'name' => 'Another'])->assertJsonValidationErrors('code');
        $this->postJson(route('directory.offices.store'), ['code' => 'A B', 'name' => 'Another'])->assertJsonValidationErrors('code');

        $this->post(route('directory.sections.store', $office), ['code' => 'EVENTS', 'name' => 'Events'])->assertRedirect();
        $section = $office->sections()->sole();
        $this->patch(route('directory.sections.update', $section), ['name' => 'Events and Permits', 'is_active' => true])->assertRedirect();
        $this->patch(route('directory.offices.update', $office), ['code' => 'OTHER', 'name' => 'Tourism', 'is_active' => false])->assertRedirect();

        $this->assertSame('Events and Permits', $section->fresh()->name);
        $this->assertSame(['TOUR', 'Tourism', false], array_values($office->fresh()->only(['code', 'name', 'is_active'])));
        $this->assertSame(
            ['office.created', 'section.created', 'section.updated', 'office.updated'],
            DB::table('admin_audit_logs')->orderBy('id')->pluck('action')->all(),
        );

        // Saving without a change leaves no audit entry.
        $this->patch(route('directory.offices.update', $office), ['name' => 'Tourism', 'is_active' => false]);
        $this->assertDatabaseCount('admin_audit_logs', 4);
    }

    public function test_an_office_in_use_cannot_be_retired(): void
    {
        $this->seed(DocumentRegisterSeeder::class);
        $admin = $this->admin();
        $staff = User::factory()->create();
        $office = $staff->office;
        $retire = ['name' => $office->name, 'is_active' => false];
        $url = route('directory.offices.update', $office);

        $this->actingAs($admin)->patchJson($url, $retire)->assertJsonValidationErrors('is_active');
        $this->post(route('documents.store'), $this->intake($office->id))->assertRedirect();
        $staff->forceFill(['is_active' => false])->save();
        $this->patchJson($url, $retire)->assertJsonValidationErrors('is_active');

        DB::table('documents')->update(['completed_at' => now()]);
        $this->patch($url, $retire)->assertRedirect();
        $this->assertFalse($office->fresh()->is_active);
        $this->postJson(route('documents.store'), $this->intake($office->id))->assertJsonValidationErrors('office_id');
    }

    public function test_register_choices_can_be_added_changed_and_retired(): void
    {
        $this->seed(DocumentRegisterSeeder::class);
        $this->actingAs($this->admin());

        $this->post(route('configuration.types.store'), ['name' => 'Building Permit'])->assertRedirect(route('configuration.index'));
        $this->postJson(route('configuration.types.store'), ['name' => 'Building Permit'])->assertJsonValidationErrors('name');
        // This name produces the same generated code as the first one.
        $this->post(route('configuration.types.store'), ['name' => 'Building-Permit'])->assertRedirect();
        $this->assertDatabaseHas('document_types', ['code' => 'building_permit', 'name' => 'Building Permit', 'is_active' => true]);
        $this->assertDatabaseHas('document_types', ['name' => 'Building-Permit']);

        $simple = DB::table('processing_categories')->where('code', 'simple')->value('id');
        $this->patchJson(route('configuration.categories.update', $simple), ['name' => 'Simple', 'working_days' => 0, 'is_active' => true])
            ->assertJsonValidationErrors('working_days');
        $this->patch(route('configuration.categories.update', $simple), ['name' => 'Simple', 'working_days' => 5, 'is_active' => true])->assertRedirect();
        $this->getJson(route('documents.preview', ['received_on' => '2026-12-10', 'processing_category_id' => $simple]))
            ->assertExactJson(['due_on' => '2026-12-17']);

        $this->patchJson(route('configuration.types.update', 9999), ['name' => 'Missing', 'is_active' => true])->assertNotFound();
        DB::table('processing_categories')->where('id', '!=', $simple)->update(['is_active' => false]);
        $this->patchJson(route('configuration.categories.update', $simple), ['name' => 'Simple', 'working_days' => 5, 'is_active' => false])
            ->assertJsonValidationErrors('is_active');
    }

    public function test_holidays_can_be_saved_and_removed_without_moving_existing_due_dates(): void
    {
        $this->seed(DocumentRegisterSeeder::class);
        $admin = $this->admin();
        $staff = User::factory()->create();
        $this->actingAs($admin)->post(route('documents.store'), $this->intake($staff->office_id))->assertRedirect();
        $due = DB::table('documents')->value('due_on');
        $category = DB::table('processing_categories')->where('code', 'simple')->value('id');
        $preview = route('documents.preview', ['received_on' => '2026-12-10', 'processing_category_id' => $category]);

        $this->post(route('configuration.holidays.store'), ['date' => '2026-12-11', 'name' => 'Local holiday'])->assertRedirect();
        $this->getJson($preview)->assertExactJson(['due_on' => '2026-12-16']);
        $this->assertSame($due, DB::table('documents')->value('due_on'));

        $this->delete(route('configuration.holidays.destroy', '2026-12-11'))->assertRedirect();
        $this->getJson($preview)->assertExactJson(['due_on' => '2026-12-15']);
        $this->assertSame(['holiday.saved', 'holiday.removed'], DB::table('admin_audit_logs')->orderBy('id')->pluck('action')->all());

        // The deployment command has no signed-in actor.
        $this->artisan('tracker:holiday', ['date' => '2027-01-01', 'name' => 'New Year'])->assertSuccessful();
        $this->assertDatabaseHas('admin_audit_logs', ['action' => 'holiday.saved', 'target' => '2027-01-01', 'actor_id' => null]);
    }

    public function test_audit_log_shows_readable_changes_and_filters_by_manila_date(): void
    {
        $admin = $this->admin();
        $assessor = Office::query()->create(['code' => 'ASSR', 'name' => 'Assessor']);
        $staff = User::factory()->create();
        $this->travelTo(CarbonImmutable::parse('2027-01-04 17:30:00', 'UTC'));
        $this->actingAs($admin)->patch(route('staff.update', $staff), [
            'name' => $staff->name, 'email' => $staff->email, 'role' => 'office_admin', 'office_id' => $assessor->id,
        ])->assertRedirect();
        $this->patch(route('directory.offices.update', $assessor), ['name' => 'Municipal Assessor', 'is_active' => true])->assertRedirect();

        $this->get(route('audit.index', ['area' => 'staff']))->assertInertia(fn (Assert $page) => $page
            ->component('audit/index')->has('entries.data', 1)
            ->where('entries.data.0.actor', $admin->name)
            ->where('entries.data.0.target', "{$staff->name} ({$staff->username})")
            ->where('entries.data.0.changes', [
                ['field' => 'role', 'before' => 'Staff', 'after' => 'Office Admin'],
                ['field' => 'office', 'before' => "Mayor's Office", 'after' => 'Municipal Assessor'],
            ]));
        $this->get(route('audit.index', ['search' => 'ASSR']))->assertInertia(fn (Assert $page) => $page
            ->has('entries.data', 1)->where('entries.data.0.action', 'office.updated'));

        // 17:30 UTC on 4 January is already 5 January in Manila.
        foreach (['2027-01-04' => 0, '2027-01-05' => 2, '2027-01-06' => 0] as $date => $count) {
            $this->get(route('audit.index', ['from' => $date, 'to' => $date]))
                ->assertInertia(fn (Assert $page) => $page->has('entries.data', $count));
        }
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => StaffRole::SystemAdmin, 'office_id' => null]);
    }

    private function intake(int $officeId): array
    {
        return [
            'submission_key' => (string) Str::uuid(),
            'office_id' => $officeId,
            'received_on' => '2026-12-10',
            'origin' => 'internal',
            'subject' => 'Example',
            'priority' => 'normal',
            'document_type_id' => DB::table('document_types')->where('code', 'other')->value('id'),
            'processing_category_id' => DB::table('processing_categories')->where('code', 'simple')->value('id'),
        ];
    }
}
