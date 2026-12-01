<?php

namespace App\Http\Controllers\Rider;

use App\Http\Controllers\Controller;
use App\Models\Shipment;
use App\Services\ShipmentTrackingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Support\DeliveryMapPresenter;
use Illuminate\View\View;

class ShipmentTrackingController extends Controller
{
    public function store(Request $request, Shipment $shipment, ShipmentTrackingService $tracking): JsonResponse
    {
        $data = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'accuracy' => ['nullable', 'numeric', 'min:0', 'max:100000'],
            'heading' => ['nullable', 'numeric', 'min:0', 'max:360'],
            'speed' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ]);
        $rider = $request->user()->rider()->where('is_active', true)->firstOrFail();
        $shipment = $tracking->update($shipment, $rider, (float) $data['latitude'], (float) $data['longitude'], [
            'accuracy_m' => isset($data['accuracy']) ? (int) round($data['accuracy']) : null,
            'heading' => $data['heading'] ?? null,
            'speed_mps' => $data['speed'] ?? null,
        ]);

        return response()->json([
            'latitude' => (float) $shipment->current_latitude,
            'longitude' => (float) $shipment->current_longitude,
            'updated_at' => $shipment->location_updated_at?->toIso8601String(),
        ]);
    }

    /** Full-screen delivery map for the rider assigned to this shipment. */
    public function map(Request $request, Shipment $shipment): View
    {
        $this->assertAssigned($request, $shipment);
        $shipment->loadMissing(['sellerOrder.order', 'sellerOrder.seller']);

        return view('rider.delivery-map', [
            'shipment' => $shipment,
            'order' => $shipment->sellerOrder?->order,
            'payload' => DeliveryMapPresenter::present($shipment, 'rider'),
            'canShare' => (int) $shipment->rider_id === (int) $this->rider($request)->id,
        ]);
    }

    public function mapData(Request $request, Shipment $shipment): JsonResponse
    {
        $this->assertAssigned($request, $shipment);

        return response()->json(DeliveryMapPresenter::present($shipment->fresh(), 'rider'));
    }

    private function rider(Request $request): \App\Models\Rider
    {
        return $request->user()->rider()->where('is_active', true)->firstOrFail();
    }

    /** Only the delivery rider or pickup rider on this shipment may see its map. */
    private function assertAssigned(Request $request, Shipment $shipment): void
    {
        $rider = $this->rider($request);
        abort_unless(in_array((int) $rider->id, [(int) $shipment->rider_id, (int) $shipment->pickup_rider_id], true), 404);
    }
}
