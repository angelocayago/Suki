<?php

namespace Tests\Feature\Tracking;

use App\Enums\OrderStatus;
use App\Models\Address;
use App\Models\LogisticsProvider;
use App\Models\Order;
use App\Models\Rider;
use App\Models\Role;
use App\Models\Seller;
use App\Models\SellerOrder;
use App\Models\Shipment;
use App\Models\User;
use App\Services\ShipmentTrackingService;
use App\Support\DeliveryMapPresenter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DeliveryMapTrackingTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role): User
    {
        $user = User::factory()->create(['role' => $role, 'status' => 'active', 'is_suspended' => false]);
        $user->roles()->syncWithoutDetaching([Role::query()->firstOrCreate(['name' => $role])->id]);

        return $user->forgetCachedRoles();
    }

    private function context(OrderStatus $status = OrderStatus::OutForDelivery): array
    {
        $buyer = $this->user('buyer');
        $sellerUser = $this->user('seller');
        $logisticsUser = $this->user('logistics');
        $riderUser = $this->user('rider');
        $pickup = Address::query()->create(['user_id' => $sellerUser->id, 'label' => 'Shop', 'recipient' => 'Shop', 'phone' => '09170000000', 'line1' => '1 Shop St', 'city' => 'Makati', 'province' => 'NCR', 'barangay' => 'Poblacion', 'latitude' => 14.5547, 'longitude' => 121.0244]);
        $seller = Seller::create(['user_id' => $sellerUser->id, 'name' => 'Map Seller', 'slug' => 'map-seller', 'status' => 'approved', 'pickup_address_id' => $pickup->id]);
        $provider = LogisticsProvider::create(['user_id' => $logisticsUser->id, 'name' => 'Map Logistics', 'slug' => 'map-logistics', 'status' => 'approved']);
        $rider = Rider::create(['user_id' => $riderUser->id, 'logistics_provider_id' => $provider->id, 'vehicle_type' => 'Motorcycle', 'plate_no' => 'MAP-001', 'is_active' => true]);
        $order = Order::create(['order_number' => 'MAP-ORDER', 'reference' => 'MAP-ORDER', 'buyer_id' => $buyer->id, 'status' => $status->value, 'payment_method' => 'cod', 'payment_status' => 'UNPAID', 'subtotal' => 100, 'shipping_fee' => 0, 'discount_amount' => 0, 'total_amount' => 100, 'total_minor' => 10000, 'recipient_name' => 'Juana Buyer', 'recipient_phone' => '09171234567', 'province' => 'NCR', 'municipality' => 'Quezon City', 'barangay' => 'Diliman', 'street_address' => '12 Maginhawa St', 'shipping_address' => [], 'delivery_latitude' => 14.6507, 'delivery_longitude' => 121.0494]);
        $sellerOrder = SellerOrder::create(['order_id' => $order->id, 'seller_id' => $seller->id, 'logistics_provider_id' => $provider->id, 'subtotal_minor' => 10000, 'shipping_fee_minor' => 0, 'commission_minor' => 0, 'status' => 'shipped', 'workflow_status' => $status]);
        $shipment = Shipment::create(['seller_order_id' => $sellerOrder->id, 'logistics_provider_id' => $provider->id, 'rider_id' => $rider->id, 'tracking_code' => 'MAP-001', 'status' => 'assigned', 'workflow_status' => $status, 'fee_minor' => 0, 'cod_amount_minor' => 10000, 'cod_collected' => false, 'attempts' => 0]);

        return compact('buyer', 'sellerUser', 'riderUser', 'rider', 'order', 'sellerOrder', 'shipment', 'provider');
    }

    public function test_real_pings_are_stored_with_metadata_and_duplicates_are_suppressed(): void
    {
        extract($this->context());

        $this->actingAs($riderUser)->postJson(route('rider.shipments.location.store', $shipment), ['latitude' => 14.6000, 'longitude' => 121.0300, 'accuracy' => 12.4, 'heading' => 90, 'speed' => 7.5])->assertOk();
        $this->assertDatabaseHas('shipment_location_pings', ['shipment_id' => $shipment->id, 'rider_id' => $rider->id, 'accuracy_m' => 12, 'heading' => 90]);

        // Same spot within 10 s: no new ping, no write amplification.
        $this->postJson(route('rider.shipments.location.store', $shipment), ['latitude' => 14.60001, 'longitude' => 121.03001])->assertOk();
        $this->assertSame(1, DB::table('shipment_location_pings')->where('shipment_id', $shipment->id)->count());

        $this->postJson(route('rider.shipments.location.store', $shipment), ['latitude' => 14.6200, 'longitude' => 121.0400])->assertOk();
        $this->assertSame(2, DB::table('shipment_location_pings')->where('shipment_id', $shipment->id)->count());

        $this->postJson(route('rider.shipments.location.store', $shipment), ['latitude' => 14.6, 'longitude' => 121.0, 'heading' => 400])->assertJsonValidationErrors('heading');
    }

    public function test_ping_history_is_bounded_per_shipment(): void
    {
        extract($this->context());
        $service = app(ShipmentTrackingService::class);
        for ($i = 0; $i < ShipmentTrackingService::MAX_PINGS_PER_SHIPMENT + 5; $i++) {
            $this->travel(11)->seconds();
            $service->update($shipment, $rider, 14.60 + $i * 0.001, 121.03);
        }
        $this->assertSame(ShipmentTrackingService::MAX_PINGS_PER_SHIPMENT, DB::table('shipment_location_pings')->where('shipment_id', $shipment->id)->count());
    }

    public function test_buyer_payload_has_route_endpoints_trail_and_no_pickup_location(): void
    {
        extract($this->context());
        $this->actingAs($riderUser)->postJson(route('rider.shipments.location.store', $shipment), ['latitude' => 14.6000, 'longitude' => 121.0300, 'heading' => 45])->assertOk();

        $map = $this->actingAs($buyer)->getJson(route('buyer.seller-order.tracking-data', [$order, $sellerOrder]))->assertOk()->json('map');

        $this->assertTrue($map['active']);
        $this->assertSame(14.6, $map['rider']['lat']);
        $this->assertTrue($map['rider']['live']);
        $this->assertSame(45, $map['rider']['heading']);
        $this->assertCount(1, $map['trail']);
        $this->assertSame(['lat' => 14.6507, 'lng' => 121.0494, 'label' => 'Your delivery address'], $map['destination']);
        $this->assertNull($map['pickup'], 'Buyers never receive the seller pickup location.');
        $this->assertNotEmpty($map['map']['tile_url']);
    }

    public function test_stale_fix_is_reported_as_not_live(): void
    {
        extract($this->context());
        $this->actingAs($riderUser)->postJson(route('rider.shipments.location.store', $shipment), ['latitude' => 14.6, 'longitude' => 121.03])->assertOk();
        $this->travel(DeliveryMapPresenter::LIVE_SECONDS + 30)->seconds();

        $map = DeliveryMapPresenter::present($shipment->fresh(), 'buyer');
        $this->assertFalse($map['rider']['live']);
        $this->assertGreaterThan(DeliveryMapPresenter::LIVE_SECONDS, $map['rider']['age_seconds']);
    }

    public function test_trail_is_hidden_once_delivery_is_no_longer_active(): void
    {
        extract($this->context());
        $this->actingAs($riderUser)->postJson(route('rider.shipments.location.store', $shipment), ['latitude' => 14.6, 'longitude' => 121.03])->assertOk();
        $shipment->update(['workflow_status' => OrderStatus::Delivered]);

        $map = DeliveryMapPresenter::present($shipment->fresh(), 'buyer');
        $this->assertFalse($map['active']);
        $this->assertSame([], $map['trail']);
        $this->assertFalse($map['rider']['live']);
    }

    public function test_rider_map_shows_pickup_and_full_address_only_to_the_assigned_rider(): void
    {
        extract($this->context());
        $this->actingAs($riderUser)->get(route('rider.shipments.map', $shipment))->assertOk()
            ->assertSee('Delivery map')->assertSee('Juana Buyer')->assertSee('Start sharing')->assertSee('suki-delivery-map.js', false);
        $data = $this->actingAs($riderUser)->getJson(route('rider.shipments.map-data', $shipment))->assertOk()->json();
        $this->assertSame('Map Seller pickup', $data['pickup']['label']);
        $this->assertStringContainsString('12 Maginhawa St', $data['destination']['label']);

        $otherRiderUser = $this->user('rider');
        Rider::create(['user_id' => $otherRiderUser->id, 'logistics_provider_id' => $provider->id, 'vehicle_type' => 'Motorcycle', 'plate_no' => 'MAP-002', 'is_active' => true]);
        $this->actingAs($otherRiderUser)->get(route('rider.shipments.map', $shipment))->assertNotFound();
        $this->actingAs($otherRiderUser)->getJson(route('rider.shipments.map-data', $shipment))->assertNotFound();
        $this->actingAs($buyer)->get(route('rider.shipments.map', $shipment))->assertForbidden();
    }

    public function test_buyer_can_pin_an_address_and_checkout_snapshot_carries_it(): void
    {
        extract($this->context());
        $payload = ['name' => 'Juana', 'phone' => '09171234567', 'region' => '13', 'municipality' => '137404', 'barangay' => '137404001', 'street' => '12 Maginhawa', 'label' => 'Home'];
        $this->mock(\App\Services\PhilippineAddressService::class, fn ($m) => $m->shouldReceive('resolve')->andReturn([
            'region' => 'NCR', 'region_code' => '13', 'province' => null, 'province_code' => null, 'municipality' => 'Quezon City',
            'city_municipality_code' => '137404', 'barangay' => 'Diliman', 'barangay_code' => '137404001', 'postal_code' => '1101',
        ]));

        $this->actingAs($buyer)->post(route('buyer.addresses.store'), $payload + ['latitude' => 14.65071, 'longitude' => 121.04941, 'location_accuracy_m' => 8])->assertSessionHasNoErrors();
        $address = $buyer->addresses()->latest('id')->first();
        $this->assertEqualsWithDelta(14.65071, $address->latitude, 0.000001);
        $this->assertNotNull($address->location_confirmed_at);

        $this->actingAs($buyer)->post(route('buyer.addresses.store'), $payload + ['latitude' => 35.68, 'longitude' => 139.69])->assertSessionHasErrors('latitude');
        $this->actingAs($buyer)->post(route('buyer.addresses.store'), $payload + ['latitude' => 14.6])->assertSessionHasErrors('longitude');

        // Clearing the pin.
        $this->actingAs($buyer)->patch(route('buyer.addresses.update', $address->id), $payload + ['latitude' => '', 'longitude' => ''])->assertSessionHasNoErrors();
        $this->assertNull($address->fresh()->latitude);

        // Order snapshot: copied at checkout; later address edits do not move it.
        $order = Order::query()->create(['order_number' => 'SNAP-1', 'reference' => 'SNAP-1', 'buyer_id' => $buyer->id, 'status' => 'PLACED', 'payment_method' => 'cod', 'payment_status' => 'UNPAID', 'subtotal' => 1, 'shipping_fee' => 0, 'discount_amount' => 0, 'total_amount' => 1, 'total_minor' => 100, 'recipient_name' => 'J', 'recipient_phone' => '0917', 'province' => 'NCR', 'municipality' => 'QC', 'barangay' => 'D', 'street_address' => 'S', 'shipping_address' => [], 'delivery_latitude' => 14.65, 'delivery_longitude' => 121.05]);
        $address->update(['latitude' => 10.0, 'longitude' => 123.0]);
        $this->assertEqualsWithDelta(14.65, (float) $order->fresh()->delivery_latitude, 0.0001);
    }
}
