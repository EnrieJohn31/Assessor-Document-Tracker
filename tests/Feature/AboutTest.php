<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AboutTest extends TestCase
{
    use RefreshDatabase;

    public function test_about_page_is_available_to_signed_in_staff_only(): void
    {
        $this->get(route('about'))->assertRedirect(route('login'));

        $this->actingAs(User::factory()->create())->get(route('about'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('about'));
    }
}
