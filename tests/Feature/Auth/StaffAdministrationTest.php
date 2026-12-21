<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Modules\Directory\Models\Office;
use App\Modules\Identity\StaffRole;
use App\Modules\Identity\StaffSessions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class StaffAdministrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_office_admin_can_manage_staff_in_their_office_only(): void
    {
        $mayor = Office::query()->create(['code' => 'MO', 'name' => "Mayor's Office"]);
        $assessor = Office::query()->create(['code' => 'ASSR', 'name' => 'Assessor']);
        $admin = User::factory()->create(['role' => StaffRole::OfficeAdmin, 'office_id' => $mayor->id]);
        $staff = User::factory()->create(['office_id' => $mayor->id]);
        $other = User::factory()->create(['office_id' => $assessor->id]);
        $this->actingAs($admin)->get(route('staff.index'))->assertInertia(fn (Assert $page) => $page
            ->has('accounts.data', 1)
            ->where('accounts.data.0.id', $staff->id)
        );

        $this->get(route('staff.edit', $other))->assertForbidden();
        $this->postJson(route('staff.reset', $other))->assertForbidden();
        $this->patch(route('staff.status', $other), ['is_active' => false])->assertForbidden();

        $data = ['name' => 'New Staff', 'username' => 'new.staff', 'office_id' => $mayor->id, 'role' => 'staff'];
        $this->postJson(route('staff.store'), [...$data, 'office_id' => $assessor->id])->assertForbidden();
        $this->postJson(route('staff.store'), [...$data, 'role' => 'office_admin'])->assertForbidden();
        $this->postJson(route('staff.store'), [...$data, 'role' => 'system_admin'])->assertUnprocessable();
        $this->postJson(route('staff.store'), $data)->assertCreated()->assertJsonStructure(['username', 'temporary_password']);

        $this->actingAs($staff)->get(route('staff.index'))->assertForbidden();
    }

    public function test_system_admin_can_assign_admins_and_staff_across_offices(): void
    {
        $this->artisan('tracker:create-account', ['username' => 'first.admin', 'name' => 'Designated Administrator', '--system-admin' => true])->assertSuccessful();
        $this->artisan('tracker:create-account', ['username' => 'second.admin', 'name' => 'Another Administrator', '--system-admin' => true])->assertFailed();
        $sys = User::query()->where('role', StaffRole::SystemAdmin->value)->sole();
        $sys->forceFill(['must_change_password' => false])->save();
        $this->assertTrue($sys->canSignIn());

        $office = Office::query()->create(['code' => 'MO', 'name' => "Mayor's Office"]);
        $assessor = Office::query()->create(['code' => 'ASSR', 'name' => 'Assessor']);
        $records = $assessor->sections()->create(['code' => 'RECORDS', 'name' => 'Records']);

        $payload = ['name' => 'Office Administrator', 'username' => 'office.admin', 'role' => 'office_admin', 'office_id' => $office->id];
        $this->actingAs($sys)->postJson(route('staff.store'), [...$payload, 'section_id' => $records->id])
            ->assertUnprocessable()->assertJsonValidationErrors('section_id');
        $this->postJson(route('staff.store'), $payload)->assertCreated();
        $this->postJson(route('staff.store'), [...$payload, 'username' => 'other.admin'])
            ->assertUnprocessable()->assertJsonValidationErrors('role');
        $staff = User::factory()->create(['office_id' => $office->id]);
        $oldVersion = $staff->access_version;

        $this->patch(route('staff.update', $staff), [
            'name' => $staff->name, 'role' => 'staff', 'office_id' => $assessor->id, 'section_id' => $records->id,
        ])->assertRedirect();
        $this->assertSame($records->id, $staff->fresh()->section_id);
        $this->assertSame($oldVersion + 1, $staff->fresh()->access_version);
        $this->assertDatabaseHas('admin_audit_logs', ['actor_id' => $sys->id, 'subject_id' => $staff->id, 'action' => 'staff.updated']);
        $this->patch(route('staff.status', $sys), ['is_active' => false])->assertForbidden();
    }

    public function test_reset_and_suspension_clear_sessions_and_block_stale_access(): void
    {
        $staff = User::factory()->create();
        $admin = User::factory()->create(['role' => StaffRole::OfficeAdmin, 'office_id' => $staff->office_id]);
        $version = $staff->access_version;

        $this->actingAs($admin)->postJson(route('staff.reset', $staff))->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertSessionMissing('temporary_password');

        $staff->refresh();
        $this->assertTrue($staff->must_change_password);
        $this->assertSame($version + 1, $staff->access_version);
        $this->assertFalse(Hash::check('password', $staff->password));
        $this->actingAs($staff)->withSession([StaffSessions::VERSION => $version])
            ->get(route('dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();

        $this->actingAs($admin)->patch(route('staff.status', $staff), ['is_active' => false])->assertRedirect();
        $this->actingAs($staff->fresh())->get(route('dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();
        $this->assertDatabaseHas('admin_audit_logs', ['actor_id' => $admin->id, 'subject_id' => $staff->id, 'action' => 'staff.suspended']);
    }

    public function test_five_bad_passwords_lock_the_account_across_devices_and_expiry_is_audited(): void
    {
        $staff = User::factory()->create();
        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->withServerVariables(['REMOTE_ADDR' => "192.0.2.{$attempt}"])
                ->post(route('login.store'), ['username' => $staff->username, 'password' => 'wrong'])
                ->assertSessionHasErrors('username');
        }
        $this->assertTrue($staff->fresh()->locked_until->isFuture());
        $this->assertDatabaseHas('admin_audit_logs', ['subject_id' => $staff->id, 'action' => 'staff.locked']);

        $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.6'])
            ->post(route('login.store'), ['username' => $staff->username, 'password' => 'password'])
            ->assertSessionHasErrors('username');
        $this->assertGuest();

        $this->travel(16)->minutes();
        $this->post(route('login.store'), ['username' => $staff->username, 'password' => 'password'])->assertRedirect();
        $this->assertAuthenticatedAs($staff);
        $this->assertNull($staff->fresh()->locked_until);
        $this->assertDatabaseHas('admin_audit_logs', ['subject_id' => $staff->id, 'action' => 'staff.lock_expired']);
    }
}
