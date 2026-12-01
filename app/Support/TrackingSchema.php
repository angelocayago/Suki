<?php

namespace App\Support;

use Illuminate\Support\Facades\Schema;

/**
 * Map/route features switch on only after the additive tracking migration
 * (2026_12_01_000002) is applied. Before that, tracking behaves exactly as it
 * did: last reported rider point only, no pins, no history.
 */
final class TrackingSchema
{
    public static function pins(): bool
    {
        return SchemaFlags::has('tracking-pins', fn () => Schema::hasColumn('addresses', 'latitude') && Schema::hasColumn('orders', 'delivery_latitude'));
    }

    public static function pings(): bool
    {
        return SchemaFlags::has('tracking-pings', fn () => Schema::hasTable('shipment_location_pings'));
    }
}
