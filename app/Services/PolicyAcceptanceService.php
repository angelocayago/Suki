<?php

namespace App\Services;

use App\Models\PolicyAcceptance;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\Schema;

/**
 * Records that an account accepted the current Terms of Service and Privacy
 * Policy. The version is the SHA-256 of the exact policy text served at
 * /policies/{policy}, so a later edit by an Admin produces a new version.
 */
class PolicyAcceptanceService
{
    /** Policy slug => settings key, matching PublicContentController::POLICIES. */
    public const POLICIES = [
        'terms-of-service' => 'terms_of_service',
        'privacy-policy' => 'privacy_policy',
    ];

    public function version(string $policy): string
    {
        $content = (string) Setting::query()->where('key', self::POLICIES[$policy])->value('value');

        return hash('sha256', $content);
    }

    /** Call inside the registration transaction, after the account exists. */
    public function recordRegistration(User $user, string $context): void
    {
        // Fail closed only once the audit table is deployed; older databases
        // keep registering while the migration is pending.
        if (! Schema::hasTable('policy_acceptances')) return;

        $request = app()->bound('request') ? request() : null;
        foreach (array_keys(self::POLICIES) as $policy) {
            PolicyAcceptance::query()->firstOrCreate(
                ['user_id' => $user->id, 'policy' => $policy, 'version' => $this->version($policy)],
                [
                    'context' => $context,
                    'accepted_at' => now(),
                    'ip_address' => $request?->ip(),
                    'user_agent' => $request ? mb_substr((string) $request->userAgent(), 0, 255) : null,
                ],
            );
        }
    }
}
