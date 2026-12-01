<?php

namespace App\Support;

use App\Models\User;

/**
 * One place that decides which portal a signed-in account lands on.
 *
 * Precedence is deliberate: administrative roles first (they must never be
 * dropped into a customer portal), then the operational roles, then buyer.
 */
final class RoleHome
{
    public const PRECEDENCE = ['superadmin', 'admin', 'logistics', 'rider', 'seller', 'buyer'];

    public static function primaryRole(User $user): ?string
    {
        foreach (self::PRECEDENCE as $role) {
            if ($user->hasRole($role)) {
                return $role;
            }
        }

        return null;
    }

    public static function routeName(User $user): string
    {
        return match (self::primaryRole($user)) {
            'superadmin', 'admin' => 'admin.dashboard',
            'logistics' => 'logistics.dashboard',
            'rider' => 'rider.dashboard',
            'seller' => 'seller.dashboard',
            'buyer' => 'buyer.home',
            default => 'login',
        };
    }

    public static function url(User $user): string
    {
        return route(self::routeName($user));
    }
}
