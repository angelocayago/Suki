<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * ADDITIVE ONLY. Lets one seller account sell in several root categories,
 * each approved by an administrator, instead of opening a second account.
 *
 * - Existing category_seller rows keep status NULL, so legacy compatibility
 *   rows still grant nothing (unchanged behaviour).
 * - Only the row that matches each seller's current primary category
 *   (sellers.category_id) is marked "approved".
 * - No rows or columns are removed.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('category_seller', function (Blueprint $table) {
            $table->string('status', 20)->nullable()->after('assigned_by');
            $table->string('request_note', 500)->nullable()->after('status');
            $table->timestamp('requested_at')->nullable()->after('request_note');
            $table->foreignId('decided_by')->nullable()->after('requested_at')->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable()->after('decided_by');
            $table->string('decision_note', 500)->nullable()->after('decided_at');
            $table->index(['seller_id', 'status'], 'category_seller_seller_status_index');
        });

        DB::table('category_seller')
            ->whereExists(fn ($query) => $query->select(DB::raw(1))
                ->from('sellers')
                ->whereColumn('sellers.id', 'category_seller.seller_id')
                ->whereColumn('sellers.category_id', 'category_seller.category_id'))
            ->update(['status' => 'approved']);
    }

    public function down(): void
    {
        Schema::table('category_seller', function (Blueprint $table) {
            $table->dropIndex('category_seller_seller_status_index');
            $table->dropConstrainedForeignId('decided_by');
            $table->dropColumn(['status', 'request_note', 'requested_at', 'decided_at', 'decision_note']);
        });
    }
};
