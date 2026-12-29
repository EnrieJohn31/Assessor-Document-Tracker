<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DocumentationTest extends TestCase
{
    use RefreshDatabase;

    public function test_documentation_is_available_to_signed_in_staff_only(): void
    {
        $this->get(route('documentation'))->assertRedirect(route('login'));

        $this->actingAs(User::factory()->create())->get(route('documentation'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('documentation'));
    }
}
