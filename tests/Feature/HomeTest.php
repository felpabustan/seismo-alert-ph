<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class HomeTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_sees_public_homepage(): void
    {
        $response = $this->get(route('home'));

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Home')
            ->where('authenticated', false)
        );
    }

    public function test_authenticated_user_sees_homepage_with_earthquake_data(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
            'latitude' => 14.5995,
            'longitude' => 120.9842,
        ]);

        $response = $this->actingAs($user)->get(route('home'));

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Home')
            ->where('authenticated', true)
            ->has('earthquakes')
            ->has('userLocation')
        );
    }
}
