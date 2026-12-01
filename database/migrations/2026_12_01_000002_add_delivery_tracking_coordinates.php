<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * ADDITIVE ONLY. Enables route maps and the animated delivery marker.
 *
 * - addresses: optional pin chosen by the owner (buyer delivery / seller pickup).
 * - orders: snapshot of the delivery pin at checkout, so later address edits
 *   never move an in-flight delivery.
 * - shipment_location_pings: short history of real rider GPS fixes (no
 *   simulated points are ever stored).
 *
 * Every new column is nullable; existing rows are untouched.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('addresses', function (Blueprint $table) {
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->unsignedInteger('location_accuracy_m')->nullable();
            $table->timestamp('location_confirmed_at')->nullable();
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->decimal('delivery_latitude', 10, 7)->nullable();
            $table->decimal('delivery_longitude', 10, 7)->nullable();
        });

        Schema::create('shipment_location_pings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shipment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('rider_id')->constrained()->cascadeOnDelete();
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->unsignedInteger('accuracy_m')->nullable();
            $table->unsignedSmallInteger('heading')->nullable();
            $table->decimal('speed_mps', 6, 2)->nullable();
            $table->timestamp('recorded_at');
            $table->timestamp('created_at')->nullable();
            $table->index(['shipment_id', 'recorded_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shipment_location_pings');
        Schema::table('orders', fn (Blueprint $table) => $table->dropColumn(['delivery_latitude', 'delivery_longitude']));
        Schema::table('addresses', fn (Blueprint $table) => $table->dropColumn(['latitude', 'longitude', 'location_accuracy_m', 'location_confirmed_at']));
    }
};
