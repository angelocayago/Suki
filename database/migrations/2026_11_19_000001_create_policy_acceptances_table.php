<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Append-only record of which version of the Terms of Service and Privacy
 * Policy an account accepted, and when. Additive; no existing data changes.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('policy_acceptances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('policy', 40);
            // SHA-256 of the exact policy text shown when it was accepted.
            $table->string('version', 64);
            $table->string('context', 40);
            $table->timestamp('accepted_at');
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'policy', 'version']);
            $table->index(['policy', 'version']);
        });
    }

    public function down(): void
    {
        throw new RuntimeException('Policy acceptance history is an audit record and must be retained.');
    }
};
