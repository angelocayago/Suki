<?php

namespace Tests\Feature\Seller;

use App\Models\Category;
use App\Models\Role;
use App\Models\Seller;
use App\Models\User;
use App\Services\SellerCategoryRequestService;
use App\Services\SellerCategoryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SellerMultiCategoryTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role, string $email): User
    {
        $user = User::query()->create([
            'name' => ucfirst($role), 'email' => $email, 'phone' => '0917'.random_int(1000000, 9999999),
            'password' => 'Password123', 'role' => $role, 'status' => 'active', 'is_suspended' => false,
        ]);
        $user->roles()->syncWithoutDetaching([Role::query()->firstOrCreate(['name' => $role])->id]);

        return $user->forgetCachedRoles();
    }

    private function tree(string $root, array $children): array
    {
        $r = Category::query()->create(['name' => $root, 'slug' => str($root)->slug(), 'is_active' => true]);
        $kids = array_map(fn ($c) => Category::query()->create(['name' => $c, 'slug' => str($root.' '.$c)->slug(), 'parent_id' => $r->id, 'is_active' => true]), $children);

        return [$r, ...$kids];
    }

    private function seller(Category $primary): array
    {
        $user = $this->user('seller', 'shop'.random_int(100, 999).'@example.test');
        $seller = Seller::query()->create(['user_id' => $user->id, 'name' => 'Multi Shop', 'slug' => 'multi-shop-'.random_int(100, 999), 'status' => 'approved', 'category_id' => $primary->id]);
        DB::table('category_seller')->insert(['seller_id' => $seller->id, 'category_id' => $primary->id, 'status' => 'approved', 'created_at' => now(), 'updated_at' => now()]);

        return [$user, $seller];
    }

    public function test_full_request_approve_flow_grants_second_root_without_a_second_account(): void
    {
        [$electronics, $phones] = $this->tree('Electronics', ['Phones']);
        [$fashion, $shoes] = $this->tree('Fashion', ['Shoes']);
        [$sellerUser, $seller] = $this->seller($electronics);
        $admin = $this->user('admin', 'admin@example.test');
        $service = app(SellerCategoryService::class);

        $this->assertTrue($service->allows($seller, $phones->id));
        $this->assertFalse($service->allows($seller, $shoes->id));

        $this->actingAs($sellerUser)->get(route('seller.categories.index'))->assertOk()->assertSee('Electronics')->assertSee('Fashion');
        $this->actingAs($sellerUser)->post(route('seller.categories.store'), ['category_id' => $fashion->id, 'note' => 'Shoes line'])
            ->assertRedirect(route('seller.categories.index'))->assertSessionHasNoErrors();
        $this->assertFalse($service->allows($seller->fresh(), $shoes->id), 'Pending must not grant access.');
        $this->assertDatabaseHas('notification_outbox', ['user_id' => $admin->id, 'title' => 'Category request']);

        $this->actingAs($admin)->get(route('admin.sellers.show', $seller))->assertOk()->assertSee('Pending requests')->assertSee('Shoes line');
        $this->actingAs($admin)->post(route('admin.sellers.category-requests.approve', [$seller, $fashion]))->assertRedirect()->assertSessionHasNoErrors();

        $this->assertTrue($service->allows($seller->fresh(), $shoes->id));
        $this->assertTrue($service->allows($seller->fresh(), $phones->id));
        $this->assertSame((int) $electronics->id, (int) $seller->fresh()->category_id, 'Primary category unchanged.');
        $this->assertSame(1, Seller::query()->where('user_id', $sellerUser->id)->count(), 'Still one seller account.');
        $this->assertDatabaseHas('notification_outbox', ['user_id' => $sellerUser->id, 'title' => 'Category approved']);

        $labels = $service->allowedCategories($seller->fresh())->pluck('display_name')->all();
        $this->assertContains('Electronics › Phones', $labels);
        $this->assertContains('Fashion › Shoes', $labels);
    }

    public function test_reject_requires_reason_and_rerequest_is_allowed(): void
    {
        [$electronics] = $this->tree('Electronics', ['Phones']);
        [$fashion, $shoes] = $this->tree('Fashion', ['Shoes']);
        [$sellerUser, $seller] = $this->seller($electronics);
        $admin = $this->user('admin', 'admin@example.test');

        $this->actingAs($sellerUser)->post(route('seller.categories.store'), ['category_id' => $fashion->id]);
        $this->actingAs($admin)->post(route('admin.sellers.category-requests.reject', [$seller, $fashion]))->assertSessionHasErrors('note');
        $this->actingAs($admin)->post(route('admin.sellers.category-requests.reject', [$seller, $fashion]), ['note' => 'Need supplier documents'])->assertSessionHasNoErrors();

        $this->assertFalse(app(SellerCategoryService::class)->allows($seller->fresh(), $shoes->id));
        $this->actingAs($sellerUser)->get(route('seller.categories.index'))->assertSee('Need supplier documents')->assertSee('Rejected');

        $this->actingAs($sellerUser)->post(route('seller.categories.store'), ['category_id' => $fashion->id])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('category_seller', ['seller_id' => $seller->id, 'category_id' => $fashion->id, 'status' => 'pending']);
    }

    public function test_requests_are_validated(): void
    {
        [$electronics, $phones] = $this->tree('Electronics', ['Phones']);
        [$fashion] = $this->tree('Fashion', ['Shoes']);
        [$sellerUser, $seller] = $this->seller($electronics);

        $this->actingAs($sellerUser)->post(route('seller.categories.store'), ['category_id' => $phones->id])->assertSessionHasErrors('category_id');
        $this->actingAs($sellerUser)->post(route('seller.categories.store'), ['category_id' => $electronics->id])->assertSessionHasErrors('category_id');
        $this->actingAs($sellerUser)->post(route('seller.categories.store'), ['category_id' => $fashion->id]);
        $this->actingAs($sellerUser)->post(route('seller.categories.store'), ['category_id' => $fashion->id])->assertSessionHasErrors('category_id');
        $this->assertSame(1, DB::table('category_seller')->where('seller_id', $seller->id)->where('status', 'pending')->count());
    }

    public function test_only_admins_can_decide_and_sellers_cannot_touch_other_stores(): void
    {
        [$electronics] = $this->tree('Electronics', ['Phones']);
        [$fashion] = $this->tree('Fashion', ['Shoes']);
        [$sellerUser, $seller] = $this->seller($electronics);
        [$otherUser] = $this->seller($electronics);
        $this->actingAs($sellerUser)->post(route('seller.categories.store'), ['category_id' => $fashion->id]);

        $this->actingAs($sellerUser)->post(route('admin.sellers.category-requests.approve', [$seller, $fashion]))->assertForbidden();
        $this->actingAs($otherUser)->post(route('admin.sellers.category-requests.approve', [$seller, $fashion]))->assertForbidden();
        $this->post('/logout');
        $this->post(route('admin.sellers.category-requests.approve', [$seller, $fashion]))->assertRedirect();
        $this->assertDatabaseHas('category_seller', ['seller_id' => $seller->id, 'category_id' => $fashion->id, 'status' => 'pending']);

        $buyer = $this->user('buyer', 'buyer@example.test');
        $this->actingAs($buyer)->get(route('seller.categories.index'))->assertForbidden();
    }

    public function test_legacy_pivot_rows_without_status_still_grant_nothing(): void
    {
        [$electronics] = $this->tree('Electronics', ['Phones']);
        [$fashion, $shoes] = $this->tree('Fashion', ['Shoes']);
        [, $seller] = $this->seller($electronics);
        $seller->allowedCategories()->attach($fashion);

        $this->assertFalse(app(SellerCategoryService::class)->allows($seller->fresh(), $shoes->id));
    }

    public function test_admin_assignment_sets_primary_extras_and_revokes_removed(): void
    {
        [$electronics, $phones] = $this->tree('Electronics', ['Phones']);
        [$fashion, $shoes] = $this->tree('Fashion', ['Shoes']);
        [$home, $kitchen] = $this->tree('Home', ['Kitchen']);
        [, $seller] = $this->seller($electronics);
        $admin = $this->user('admin', 'admin@example.test');
        $service = app(SellerCategoryService::class);

        $this->actingAs($admin)->put(route('admin.sellers.allowed-categories.update', $seller), [
            'primary_category' => $fashion->id, 'categories' => [$electronics->id, $home->id],
        ])->assertSessionHasNoErrors();
        $fresh = $seller->fresh();
        $this->assertSame((int) $fashion->id, (int) $fresh->category_id);
        foreach ([$phones, $shoes, $kitchen] as $child) $this->assertTrue($service->allows($fresh, $child->id));

        $this->actingAs($admin)->put(route('admin.sellers.allowed-categories.update', $seller), [
            'primary_category' => $fashion->id, 'categories' => [],
        ])->assertSessionHasNoErrors();
        $fresh = $seller->fresh();
        $this->assertFalse($service->allows($fresh, $phones->id));
        $this->assertTrue($service->allows($fresh, $shoes->id));
        $this->assertDatabaseHas('category_seller', ['seller_id' => $seller->id, 'category_id' => $electronics->id, 'status' => 'revoked']);

        // Subcategories cannot be assigned as main categories.
        $this->actingAs($admin)->put(route('admin.sellers.allowed-categories.update', $seller), ['primary_category' => $phones->id])
            ->assertSessionHasErrors('primary_category');
    }

    public function test_max_roots_is_enforced(): void
    {
        $roots = [];
        foreach (range(1, SellerCategoryRequestService::MAX_ROOTS + 1) as $i) [$roots[]] = $this->tree("Root {$i}", ["Child {$i}"]);
        [$sellerUser, $seller] = $this->seller($roots[0]);
        $admin = $this->user('admin', 'admin@example.test');

        $this->actingAs($admin)->put(route('admin.sellers.allowed-categories.update', $seller), [
            'primary_category' => $roots[0]->id, 'categories' => collect($roots)->pluck('id')->all(),
        ])->assertSessionHasErrors('categories');

        $this->actingAs($admin)->put(route('admin.sellers.allowed-categories.update', $seller), [
            'primary_category' => $roots[0]->id, 'categories' => collect($roots)->take(SellerCategoryRequestService::MAX_ROOTS)->pluck('id')->all(),
        ])->assertSessionHasNoErrors();
        $this->actingAs($sellerUser)->post(route('seller.categories.store'), ['category_id' => end($roots)->id])->assertSessionHasErrors('category_id');
    }
}
