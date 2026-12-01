<?php

namespace App\Support;

use Illuminate\Support\Facades\Schema;

/**
 * Multi-category features switch on only after the additive category_seller
 * migration (2026_12_01_000001) has run, so the app keeps working (single
 * category, unchanged) against the old schema.
 */
final class SellerCategorySchema
{
    public static function ready(): bool
    {
        return SchemaFlags::has('seller-category-approval', fn () => Schema::hasTable('category_seller')
            && Schema::hasColumn('category_seller', 'status')
            && Schema::hasColumn('category_seller', 'requested_at'));
    }
}
