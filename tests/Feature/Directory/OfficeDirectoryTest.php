<?php

namespace Tests\Feature\Directory;

use App\Models\User;
use App\Modules\Directory\Models\Office;
use Database\Seeders\OfficeDirectorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class OfficeDirectoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_directory_requires_staff_sign_in_and_a_permanent_password(): void
    {
        $this->get(route('directory.index'))->assertRedirect(route('login'));

        $staff = User::factory()->create(['must_change_password' => true]);
        $this->actingAs($staff)->get(route('directory.index'))
            ->assertRedirect(route('password.initial.edit'));
    }

    public function test_staff_can_view_active_offices_and_their_active_sections(): void
    {
        $this->seed(OfficeDirectorySeeder::class);
        $this->assertDatabaseCount('offices', 20);
        $this->assertDatabaseCount('sections', 5);

        $assessor = Office::query()->where('code', 'ASSR')->firstOrFail();
        $assessor->sections()->where('code', 'RELEASING')->update(['is_active' => false]);
        Office::query()->where('code', 'MAO')->update(['is_active' => false]);

        $this->actingAs(User::factory()->create())->get(route('directory.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('directory/index')
                ->has('offices', 19)
                ->where('offices', function ($offices): bool {
                    $byCode = $offices->keyBy('code');
                    $assessor = $byCode->get('ASSR');

                    return ! $byCode->has('MAO')
                        && $assessor['name'] === "Municipal Assessor's Office"
                        && array_column($assessor['sections'], 'code') === [
                            'APPRAISAL',
                            'ASSESSOR-OFFICE',
                            'RECORDS',
                            'TAX-MAPPING',
                        ];
                })
            );
    }

    public function test_reseeding_keeps_local_names_status_and_stable_ids(): void
    {
        $this->seed(OfficeDirectorySeeder::class);
        $assessor = Office::query()->where('code', 'ASSR')->firstOrFail();
        $assessor->forceFill(['name' => 'Office of the Municipal Assessor', 'is_active' => false])->save();
        $records = $assessor->sections()->where('code', 'RECORDS')->firstOrFail();
        $records->update(['name' => 'Assessor Records']);

        $this->seed(OfficeDirectorySeeder::class);

        $this->assertDatabaseCount('offices', 20);
        $this->assertDatabaseCount('sections', 5);
        $this->assertDatabaseHas('offices', [
            'id' => $assessor->id,
            'code' => 'ASSR',
            'name' => 'Office of the Municipal Assessor',
            'is_active' => false,
        ]);
        $this->assertDatabaseHas('sections', [
            'id' => $records->id,
            'office_id' => $assessor->id,
            'name' => 'Assessor Records',
        ]);
        $this->assertDatabaseHas('offices', [
            'code' => 'MAO',
            'name' => 'Municipal Agriculture Office',
        ]);
    }
}
