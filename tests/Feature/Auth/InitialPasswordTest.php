<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Modules\Directory\Models\Office;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class InitialPasswordTest extends TestCase
{
    use RefreshDatabase;

    public function test_temporary_password_must_be_changed_before_staff_access(): void
    {
        $user = User::factory()->create([
            'must_change_password' => true,
            'password' => 'temporary-password',
        ]);

        $this->post(route('login.store'), [
            'username' => $user->username,
            'password' => 'temporary-password',
        ])->assertRedirect(route('dashboard', absolute: false));

        $this->get(route('dashboard'))->assertRedirect(route('password.initial.edit'));
        $this->get(route('profile.edit'))->assertRedirect(route('password.initial.edit'));
        $this->get(route('password.initial.edit'))->assertOk();

        $this->put(route('password.initial.update'), [
            'password' => 'temporary-password',
            'password_confirmation' => 'temporary-password',
        ])->assertSessionHasErrors('password');

        $this->put(route('password.initial.update'), [
            'password' => 'new-staff-password',
            'password_confirmation' => 'new-staff-password',
        ])->assertRedirect(route('dashboard'));

        $this->assertFalse($user->fresh()->must_change_password);
        $this->assertTrue(Hash::check('new-staff-password', $user->fresh()->password));
        $this->get(route('dashboard'))->assertOk();
    }

    public function test_operator_can_provision_an_account_without_email(): void
    {
        Office::query()->create(['code' => 'MO', 'name' => "Mayor's Office"]);
        $this->artisan('tracker:create-account', [
            'username' => 'Sample.Staff',
            'name' => 'Sample Staff',
            '--office' => 'MO',
        ])->assertSuccessful();

        $user = User::query()->where('username', 'sample.staff')->firstOrFail();
        $this->assertNull($user->email);
        $this->assertTrue($user->must_change_password);

        $this->artisan('tracker:create-account', [
            'username' => 'SAMPLE.STAFF',
            'name' => 'Duplicate Staff',
            '--office' => 'MO',
        ])->assertFailed();

        $this->assertDatabaseCount('users', 1);
    }
}
