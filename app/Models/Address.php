<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Address extends Model
{
    /**
     * Fields that can be mass assigned.
     */
    protected $fillable = [
        'user_id',
        'label',
        'recipient',
        'phone',
        'line1',
        'region',
        'region_code',
        'barangay',
        'barangay_code',
        'city',
        'city_municipality_code',
        'province',
        'province_code',
        'postal_code',
        'is_default',
        'latitude',
        'longitude',
        'location_accuracy_m',
        'location_confirmed_at',
    ];

    /**
     * Automatic data conversion.
     */
    protected function casts(): array
    {
        return [
            'is_default' => 'boolean',
            'latitude' => 'float',
            'longitude' => 'float',
            'location_confirmed_at' => 'datetime',
        ];
    }

    /**
     * User who owns this address.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
