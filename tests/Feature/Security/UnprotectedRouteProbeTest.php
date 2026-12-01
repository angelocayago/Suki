<?php

namespace Tests\Feature\Security;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Routes registered without route-level auth/role middleware must still refuse
 * guests and wrong-role users, and must not write to the database for them.
 */
class UnprotectedRouteProbeTest extends TestCase
{
    use RefreshDatabase;

    public static function guardedRoutes(): array
    {
        return [
            'admin approve buyer' => ['post', '/admin/buyers/{target}/approve'],
            'admin reject buyer' => ['post', '/admin/buyers/{target}/reject'],
            'legacy place order' => ['post', '/checkout/place-order-legacy'],
            'seller promotions create' => ['post', '/seller/promotions'],
            'seller promotions delete' => ['delete', '/seller/promotions/1'],
            'seller store address' => ['post', '/seller/store-profile/address'],
            'seller store banner remove' => ['post', '/seller/store-profile/banner/remove'],
            'seller store password' => ['post', '/seller/store-profile/password'],
            'seller store photo remove' => ['post', '/seller/store-profile/photo/remove'],
            'seller store profile' => ['post', '/seller/store-profile/profile'],
            'buyer profile' => ['post', '/my-account/profile'],
            'buyer password' => ['post', '/my-account/password'],
            'buyer address add' => ['post', '/my-account/addresses'],
            'buyer address default' => ['post', '/my-account/addresses/1/default'],
            'buyer address delete' => ['post', '/my-account/addresses/1/delete'],
        ];
    }

    private function pendingBuyer(): User
    {
        $user = User::query()->create([
            'name' => 'Pending Buyer', 'email' => 'pending@example.test', 'phone' => '09170000001',
            'password' => 'Password123!', 'role' => 'buyer', 'status' => 'pending', 'is_suspended' => false,
        ]);
        $user->roles()->syncWithoutDetaching([Role::query()->firstOrCreate(['name' => 'buyer'])->id]);

        return $user;
    }

    private function snapshot(): array
    {
        return [
            'users' => DB::table('users')->get()->map(fn ($r) => (array) $r)->all(),
            'orders' => DB::table('orders')->count(),
            'addresses' => DB::table('addresses')->count(),
        ];
    }

    #[DataProvider('guardedRoutes')]
    public function test_guest_is_refused_without_writes(string $method, string $uri): void
    {
        $target = $this->pendingBuyer();
        $before = $this->snapshot();
        $response = $this->{$method}(str_replace('{target}', (string) $target->id, $uri), [
            'reason' => 'probe', 'first_name' => 'X', 'last_name' => 'Y', 'email' => 'x@example.test', 'phone' => '09179999999',
        ]);

        $this->assertFalse($response->isSuccessful(), "Guest received {$response->status()} for {$method} {$uri}");
        $this->assertSame($before, $this->snapshot(), "Guest request changed data for {$method} {$uri}");
    }

    #[DataProvider('guardedRoutes')]
    public function test_wrong_role_user_cannot_change_other_accounts(string $method, string $uri): void
    {
        $target = $this->pendingBuyer();
        $rider = User::query()->create([
            'name' => 'Rider Probe', 'email' => 'rider-probe@example.test', 'phone' => '09170000002',
            'password' => 'Password123!', 'role' => 'rider', 'status' => 'active', 'is_suspended' => false,
        ]);
        $before = $this->snapshot();
        $response = $this->actingAs($rider)->{$method}(str_replace('{target}', (string) $target->id, $uri), ['reason' => 'probe']);

        $this->assertFalse($response->isSuccessful(), "Rider received {$response->status()} for {$method} {$uri}");
        $this->assertSame(DB::table('users')->where('id', $target->id)->first()->status, 'pending');
        $this->assertSame($before['orders'], DB::table('orders')->count());
    }
}
