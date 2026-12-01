<?php

namespace Tests\Feature\Auth;

use App\Models\Role;
use App\Models\User;
use App\Support\RoleHome;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;
use Tests\TestCase;

class AuthHardeningTest extends TestCase
{
    use RefreshDatabase;

    private function account(string $role, array $attributes = []): User
    {
        $user = User::query()->create(array_merge([
            'name' => ucfirst($role).' User', 'first_name' => ucfirst($role), 'last_name' => 'User',
            'email' => $role.'@example.test', 'phone' => '0917'.random_int(1000000, 9999999),
            'password' => 'OldPassword1', 'role' => $role, 'status' => 'active', 'is_suspended' => false,
        ], $attributes));
        $user->roles()->syncWithoutDetaching([Role::query()->firstOrCreate(['name' => $role])->id]);

        return $user->forgetCachedRoles();
    }

    // ---------- Forgot / reset password ----------

    public function test_forgot_password_page_is_linked_from_login(): void
    {
        $this->get(route('login'))->assertOk()->assertSee(route('password.request'), false);
        $this->get(route('password.request'))->assertOk()->assertSee('Send reset link');
    }

    public function test_reset_link_is_sent_for_existing_email_with_case_insensitive_match(): void
    {
        Notification::fake();
        $user = $this->account('buyer');

        $this->post(route('password.email'), ['email' => '  BUYER@Example.test '])
            ->assertRedirect()->assertSessionHas('success');

        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_unknown_email_gets_identical_response_and_no_mail(): void
    {
        Notification::fake();
        $this->account('buyer');

        $known = $this->from(route('password.request'))->post(route('password.email'), ['email' => 'buyer@example.test']);
        $unknown = $this->from(route('password.request'))->post(route('password.email'), ['email' => 'nobody@example.test']);

        $this->assertSame($known->getSession()->get('success'), $unknown->getSession()->get('success'));
        Notification::assertSentTimes(ResetPassword::class, 1);
    }

    public function test_suspended_account_receives_no_reset_mail(): void
    {
        Notification::fake();
        $this->account('buyer', ['is_suspended' => true]);

        $this->post(route('password.email'), ['email' => 'buyer@example.test'])->assertSessionHas('success');

        Notification::assertNothingSent();
    }

    public function test_valid_token_resets_password_once_and_then_login_works(): void
    {
        $user = $this->account('buyer');
        $token = Password::broker()->createToken($user);

        $this->get(route('password.reset', ['token' => $token, 'email' => $user->email]))->assertOk()->assertSee('Update password');
        $this->post(route('password.update'), [
            'token' => $token, 'email' => $user->email, 'password' => 'NewPassword9', 'password_confirmation' => 'NewPassword9',
        ])->assertRedirect(route('login'))->assertSessionHas('success');

        $this->assertTrue(Hash::check('NewPassword9', $user->fresh()->password));

        // Token is single-use.
        $this->post(route('password.update'), [
            'token' => $token, 'email' => $user->email, 'password' => 'Another123', 'password_confirmation' => 'Another123',
        ])->assertSessionHasErrors('email');
        $this->assertTrue(Hash::check('NewPassword9', $user->fresh()->password));

        $this->post(route('login.submit'), ['login' => $user->email, 'password' => 'NewPassword9'])
            ->assertRedirect(route('buyer.home'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_invalid_token_and_weak_password_are_rejected(): void
    {
        $user = $this->account('buyer');

        $this->post(route('password.update'), [
            'token' => 'not-a-real-token', 'email' => $user->email, 'password' => 'NewPassword9', 'password_confirmation' => 'NewPassword9',
        ])->assertSessionHasErrors('email');

        $token = Password::broker()->createToken($user);
        $this->post(route('password.update'), [
            'token' => $token, 'email' => $user->email, 'password' => 'short', 'password_confirmation' => 'short',
        ])->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check('OldPassword1', $user->fresh()->password));
    }

    public function test_reset_does_not_bypass_pending_approval(): void
    {
        $seller = $this->account('seller', ['status' => 'pending']);
        $token = Password::broker()->createToken($seller);

        $this->post(route('password.update'), [
            'token' => $token, 'email' => $seller->email, 'password' => 'NewPassword9', 'password_confirmation' => 'NewPassword9',
        ])->assertRedirect(route('login'));

        $this->post(route('login.submit'), ['login' => $seller->email, 'password' => 'NewPassword9'])
            ->assertSessionHasErrors('login');
        $this->assertGuest();
    }

    // ---------- Login throttling ----------

    public function test_web_login_is_throttled_after_repeated_failures(): void
    {
        $this->account('buyer');

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('login.submit'), ['login' => 'buyer@example.test', 'password' => 'wrong'])->assertSessionHasErrors('login');
        }

        $this->post(route('login.submit'), ['login' => 'buyer@example.test', 'password' => 'OldPassword1'])->assertStatus(429);
        $this->assertGuest();
    }

    public function test_successful_login_shows_flash_messages_on_login_page(): void
    {
        $this->withSession(['success' => 'Your Buyer account is verified and active.'])
            ->get(route('login'))->assertSee('Your Buyer account is verified and active.');
    }

    // ---------- Role routing ----------

    public function test_role_home_prefers_admin_then_operational_then_buyer(): void
    {
        $this->assertSame('admin.dashboard', RoleHome::routeName($this->account('admin')));
        $this->assertSame('logistics.dashboard', RoleHome::routeName($this->account('logistics')));
        $this->assertSame('rider.dashboard', RoleHome::routeName($this->account('rider')));
        $this->assertSame('seller.dashboard', RoleHome::routeName($this->account('seller')));
        $this->assertSame('buyer.home', RoleHome::routeName($this->account('buyer')));

        $both = $this->account('seller', ['email' => 'both@example.test']);
        $both->roles()->syncWithoutDetaching([Role::query()->firstOrCreate(['name' => 'buyer'])->id]);
        $this->assertSame('seller.dashboard', RoleHome::routeName($both->forgetCachedRoles()));
    }

    public function test_pivot_only_buyer_is_recognised_and_role_cache_refreshes(): void
    {
        $user = $this->account('seller', ['email' => 'pivot@example.test']);
        $this->assertFalse($user->hasRole('buyer'));

        $user->roles()->syncWithoutDetaching([Role::query()->firstOrCreate(['name' => 'buyer'])->id]);
        $this->assertFalse($user->hasRole('buyer'), 'Cached until explicitly cleared.');
        $this->assertTrue($user->forgetCachedRoles()->hasRole('buyer'));
        $this->assertTrue(User::query()->find($user->id)->hasRole('buyer'));
    }

    // ---------- Google OAuth diagnostics ----------

    public function test_google_redirect_refuses_cleanly_when_not_configured(): void
    {
        config(['services.google.client_id' => null]);
        Log::spy();

        $this->get(route('auth.google.redirect', ['intent' => 'buyer']))
            ->assertRedirect(route('login'))->assertSessionHasErrors('login');

        Log::shouldHaveReceived('error')->withArgs(fn ($message) => str_contains($message, 'Google OAuth is not configured'));
    }

    public function test_google_state_mismatch_is_logged_with_hosts_not_secrets(): void
    {
        Log::spy();
        Socialite::shouldReceive('driver->user')->andThrow(new InvalidStateException());

        $this->get('/auth/google/callback?state=x&code=y')->assertRedirect(route('login'))->assertSessionHasErrors('login');

        Log::shouldHaveReceived('warning')->withArgs(fn ($message, $context) => $message === 'Google OAuth state mismatch.'
            && array_key_exists('callback_host', $context) && ! array_key_exists('client_secret', $context));
    }

    public function test_google_cancel_is_reported_without_calling_google(): void
    {
        Socialite::shouldReceive('driver')->never();

        $this->get('/auth/google/callback?error=access_denied')
            ->assertRedirect(route('login'))->assertSessionHasErrors(['login' => 'Google sign-in was cancelled.']);
    }

    // ---------- Deployment safety ----------

    public function test_routes_can_be_cached_without_duplicate_names(): void
    {
        $this->assertSame(0, Artisan::call('route:cache'));
        Artisan::call('route:clear');
    }
}
