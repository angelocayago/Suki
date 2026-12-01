<?php

namespace App\Support;

use App\Enums\OrderStatus;
use App\Models\Shipment;
use Illuminate\Support\Facades\DB;

/**
 * Builds the JSON the delivery map renders. Every coordinate in it is either a
 * real rider GPS fix or a pin a person placed. Nothing here is simulated; when
 * data is missing the corresponding key is null and the UI says so.
 */
final class DeliveryMapPresenter
{
    /** A fix older than this is shown as "last seen", never as live. */
    public const LIVE_SECONDS = 120;

    public const TRAIL_MINUTES = 30;

    public const TRAIL_POINTS = 60;

    public static function config(): array
    {
        return [
            'tile_url' => (string) config('services.maps.tile_url'),
            'tile_attribution' => (string) config('services.maps.tile_attribution'),
            'routing_url' => config('services.maps.routing_enabled') ? (string) config('services.maps.routing_url') : null,
            'live_seconds' => self::LIVE_SECONDS,
        ];
    }

    /** @param 'buyer'|'rider' $viewer */
    public static function present(Shipment $shipment, string $viewer): array
    {
        $shipment->loadMissing(['sellerOrder.order', 'sellerOrder.seller.pickupAddress']);
        $order = $shipment->sellerOrder?->order;
        // Raw value: legacy rows may hold states the enum cast would reject.
        $status = OrderStatus::tryFrom(strtoupper((string) $shipment->getRawOriginal('workflow_status')));
        $active = in_array($status, [OrderStatus::AssignedToRider, OrderStatus::OutForDelivery], true)
            && strtoupper((string) $order?->status) !== 'CANCELLED';

        $rider = null;
        if ($shipment->current_latitude !== null && $shipment->current_longitude !== null) {
            $age = $shipment->location_updated_at ? max(0, now()->diffInSeconds($shipment->location_updated_at, true)) : null;
            $rider = [
                'lat' => (float) $shipment->current_latitude,
                'lng' => (float) $shipment->current_longitude,
                'updated_at' => $shipment->location_updated_at?->toIso8601String(),
                'age_seconds' => $age === null ? null : (int) $age,
                'live' => $active && $age !== null && $age <= self::LIVE_SECONDS,
                'heading' => null,
            ];
        }

        $trail = [];
        if ($active && TrackingSchema::pings()) {
            $trail = DB::table('shipment_location_pings')
                ->where('shipment_id', $shipment->id)
                ->where('recorded_at', '>=', now()->subMinutes(self::TRAIL_MINUTES))
                ->orderByDesc('id')->limit(self::TRAIL_POINTS)
                ->get(['latitude', 'longitude', 'heading', 'recorded_at'])
                ->reverse()->values()
                ->map(fn ($p) => ['lat' => (float) $p->latitude, 'lng' => (float) $p->longitude, 't' => \Illuminate\Support\Carbon::parse($p->recorded_at)->toIso8601String(), 'heading' => $p->heading === null ? null : (int) $p->heading])
                ->all();
            if ($rider && $trail !== []) {
                $rider['heading'] = end($trail)['heading'];
            }
        }

        $destination = null;
        if (TrackingSchema::pins() && $order?->delivery_latitude !== null && $order?->delivery_longitude !== null) {
            $destination = [
                'lat' => (float) $order->delivery_latitude,
                'lng' => (float) $order->delivery_longitude,
                'label' => $viewer === 'rider'
                    ? trim(implode(', ', array_filter([$order->street_address, $order->barangay, $order->municipality, $order->province])))
                    : 'Your delivery address',
            ];
        }

        // Pickup (seller location) is operational data: riders only.
        $pickup = null;
        $pickupAddress = $shipment->sellerOrder?->seller?->pickupAddress;
        if ($viewer === 'rider' && TrackingSchema::pins() && $pickupAddress?->latitude !== null && $pickupAddress?->longitude !== null) {
            $pickup = [
                'lat' => (float) $pickupAddress->latitude,
                'lng' => (float) $pickupAddress->longitude,
                'label' => ($shipment->sellerOrder?->seller?->name ?? 'Seller').' pickup',
            ];
        }

        return [
            'active' => $active,
            'status' => $status?->value,
            'rider' => $rider,
            'trail' => $trail,
            'destination' => $destination,
            'pickup' => $pickup,
            'map' => self::config(),
        ];
    }
}
