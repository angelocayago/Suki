<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Unverified registrations must not appear in the Admin approval queue. */
class AdminApplicationQueueVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_queue_and_counters_include_only_contact_verified_applicants(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active', 'is_suspended' => false]);
        $admin->roles()->attach(Role::firstOrCreate(['name' => 'admin']));

        $unverified = $this->applicant('unverified-seller@example.test', ['verification_required_at' => now()->subHour(), 'email_verified_at' => null]);
        $verified = $this->applicant('verified-seller@example.test', ['verification_required_at' => now()->subHour(), 'email_verified_at' => now()]);
        $legacy = $this->applicant('legacy-seller@example.test', ['verification_required_at' => null, 'email_verified_at' => null]);

        $page = $this->actingAs($admin)->get(route('admin.applications'))->assertOk()
            ->assertSee('verified-seller@example.test')
            ->assertSee('legacy-seller@example.test')
            ->assertDontSee('unverified-seller@example.test');
        $this->assertSame(2, $page->viewData('stats')['pending']);
        $this->assertSame(2, $page->viewData('stats')['total']);

        $this->assertEqualsCanonicalizing([$verified->id, $legacy->id], Application::withVerifiedApplicant()->pluck('id')->all());

        // Once the applicant verifies, the registration enters the queue.
        $unverified->user->forceFill(['email_verified_at' => now()])->save();
        $this->get(route('admin.applications'))->assertOk()->assertSee('unverified-seller@example.test');
    }

    private function applicant(string $email, array $attributes): Application
    {
        $user = User::factory()->create(['email' => $email, 'role' => 'seller', 'status' => 'pending', 'is_suspended' => false]);
        $user->forceFill($attributes)->save();

        return Application::create(['user_id' => $user->id, 'application_type' => 'seller', 'status' => 'pending', 'application_data' => []]);
    }
}
