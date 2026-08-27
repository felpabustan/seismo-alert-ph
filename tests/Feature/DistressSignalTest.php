<?php

namespace Tests\Feature;

use App\Jobs\SendDistressLocationJob;
use App\Models\FamilyMember;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Tests\TestCase;

class DistressSignalTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_send_distress_signal(): void
    {
        $response = $this->post(route('distress-signal.store'), [
            'latitude' => 14.5995,
            'longitude' => 120.9842,
        ]);

        $response->assertRedirect(route('login'));
    }

    public function test_authenticated_user_can_send_distress_signal(): void
    {
        Bus::fake();

        $user = User::factory()->create([
            'email_verified_at' => now(),
            'latitude' => 14.5995,
            'longitude' => 120.9842,
        ]);

        FamilyMember::query()->create([
            'user_id' => $user->id,
            'name' => 'Maria Santos',
            'phone_number' => '+639191111111',
            'relationship' => 'Spouse',
        ]);

        $response = $this->actingAs($user)->post(route('distress-signal.store'), [
            'latitude' => 14.6010,
            'longitude' => 120.9860,
        ]);

        $response->assertRedirect();
        Bus::assertDispatched(SendDistressLocationJob::class);
    }

    public function test_distress_signal_requires_family_members(): void
    {
        Bus::fake();

        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $response = $this->actingAs($user)->post(route('distress-signal.store'), [
            'latitude' => 14.6010,
            'longitude' => 120.9860,
        ]);

        $response->assertRedirect();
        $response->assertSessionHasErrors('distress');
        Bus::assertNotDispatched(SendDistressLocationJob::class);
    }
}
