<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\Rider;
use App\Models\Shipment;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ShipmentTrackingService
{
    /** Pings kept per shipment for the map trail; older ones are pruned on write. */
    public const MAX_PINGS_PER_SHIPMENT = 500;

    /**
     * @param array{accuracy_m?: int|null, heading?: int|null, speed_mps?: float|null} $meta
     */
    public function update(Shipment $shipment, Rider $rider, float $latitude, float $longitude, array $meta = []): Shipment
    {
        return DB::transaction(function () use ($shipment, $rider, $latitude, $longitude, $meta) {
            $locked = Shipment::query()->with('sellerOrder.order')->lockForUpdate()->findOrFail($shipment->id);
            $status = $locked->workflow_status;

            if (! in_array($status, [OrderStatus::AssignedToRider, OrderStatus::OutForDelivery], true)) {
                throw ValidationException::withMessages(['shipment' => 'Live location is available only for an active final-mile delivery.']);
            }
            if ($locked->sellerOrder?->order?->status === 'CANCELLED') {
                throw ValidationException::withMessages(['shipment' => 'A cancelled order cannot publish rider location.']);
            }
            if ((int) $locked->rider_id !== (int) $rider->id) {
                throw new AuthorizationException('Only the assigned delivery rider may update this shipment location.');
            }

            $recent = $locked->location_updated_at && $locked->location_updated_at->gt(now()->subSeconds(10));
            $nearby = $locked->current_latitude !== null && $locked->current_longitude !== null
                && $this->distanceMeters((float) $locked->current_latitude, (float) $locked->current_longitude, $latitude, $longitude) < 25;

            if (! ($recent && $nearby)) {
                $locked->update([
                    'current_latitude' => $latitude,
                    'current_longitude' => $longitude,
                    'location_rider_id' => $rider->id,
                    'location_updated_at' => now(),
                ]);

                if (\App\Support\TrackingSchema::pings()) {
                    DB::table('shipment_location_pings')->insert([
                        'shipment_id' => $locked->id, 'rider_id' => $rider->id,
                        'latitude' => $latitude, 'longitude' => $longitude,
                        'accuracy_m' => isset($meta['accuracy_m']) ? (int) $meta['accuracy_m'] : null,
                        'heading' => isset($meta['heading']) ? ((int) round($meta['heading'])) % 360 : null,
                        'speed_mps' => isset($meta['speed_mps']) ? round((float) $meta['speed_mps'], 2) : null,
                        'recorded_at' => now(), 'created_at' => now(),
                    ]);
                    $cutoff = DB::table('shipment_location_pings')->where('shipment_id', $locked->id)
                        ->orderByDesc('id')->skip(self::MAX_PINGS_PER_SHIPMENT)->value('id');
                    if ($cutoff) DB::table('shipment_location_pings')->where('shipment_id', $locked->id)->where('id', '<=', $cutoff)->delete();
                }
            }

            return $locked->fresh();
        }, 3);
    }

    private function distanceMeters(float $aLat, float $aLng, float $bLat, float $bLng): float
    {
        $earth = 6371000;
        $lat = deg2rad($bLat - $aLat);
        $lng = deg2rad($bLng - $aLng);
        $h = sin($lat / 2) ** 2 + cos(deg2rad($aLat)) * cos(deg2rad($bLat)) * sin($lng / 2) ** 2;

        return 2 * $earth * asin(min(1, sqrt($h)));
    }
}
