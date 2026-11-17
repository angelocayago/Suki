<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;


class Application extends Model
{
    use HasFactory;


    protected $fillable = [

        'user_id',

        'application_type',

        'application_data',

        'documents',

        'status',

        'reviewed_by',

        'reviewed_at',

        'rejection_reason',

    ];



    protected $casts = [

        'reviewed_at' => 'datetime',

        'application_data' => 'array',

        'documents' => 'array',

    ];



    /*
    |--------------------------------------------------------------------------
    | Applicant
    |--------------------------------------------------------------------------
    */

    public function user()
    {
        return $this->belongsTo(User::class);
    }



    /*
    |--------------------------------------------------------------------------
    | Reviewer (Admin)
    |--------------------------------------------------------------------------
    */

    public function reviewer()
    {
        return $this->belongsTo(
            User::class,
            'reviewed_by'
        );
    }

    public function sellerDocuments(): HasMany
    {
        return $this->hasMany(SellerDocument::class);
    }

    /**
     * Applications whose applicant has completed contact verification, using
     * the same rule as User::hasVerifiedContacts(). Unverified registrations
     * are not reviewable and must not appear in the Admin approval queue.
     */
    public function scopeWithVerifiedApplicant(\Illuminate\Database\Eloquent\Builder $query): \Illuminate\Database\Eloquent\Builder
    {
        $riderRoles = \Illuminate\Support\Facades\Schema::hasTable('roles') && \Illuminate\Support\Facades\Schema::hasTable('role_user');
        $hasVerifications = \Illuminate\Support\Facades\Schema::hasTable('account_verifications');

        return $query->whereHas('user', function ($user) use ($riderRoles, $hasVerifications) {
            $isRider = function ($q) use ($riderRoles) {
                $q->where('users.role', 'rider');
                if ($riderRoles) {
                    $q->orWhereExists(fn ($r) => $r->selectRaw('1')->from('role_user')
                        ->join('roles', 'roles.id', '=', 'role_user.role_id')
                        ->whereColumn('role_user.user_id', 'users.id')->where('roles.name', 'rider'));
                }
            };

            $user->where(function ($verified) use ($isRider, $hasVerifications) {
                // No verification required for this account.
                $verified->whereNull('users.verification_required_at')
                    // Non-riders: verified email.
                    ->orWhere(fn ($q) => $q->whereNotNull('users.email_verified_at')->whereNot($isRider));
                if (! $hasVerifications) return;
                // Riders: a channel verified in the current period, backed by a consumed code.
                foreach (['email' => 'users.email_verified_at', 'sms' => 'users.phone_verified_at'] as $channel => $column) {
                    $verified->orWhere(fn ($q) => $q->where($isRider)
                        ->whereNotNull($column)->whereColumn($column, '>=', 'users.verification_required_at')
                        ->whereExists(fn ($v) => $v->selectRaw('1')->from('account_verifications')
                            ->whereColumn('account_verifications.user_id', 'users.id')
                            ->where('account_verifications.channel', $channel)
                            ->whereNotNull('account_verifications.verified_at')
                            ->whereColumn('account_verifications.verified_at', '>=', 'users.verification_required_at')));
                }
            });
        });
    }

}
