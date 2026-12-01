<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Support\Facades\Schema;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * Fields that can be mass assigned.
     *
     * role + status are kept temporarily for compatibility
     * with the existing SUKI application.
     */
    protected $fillable = [
        'role',
        'first_name',
        'last_name',
        'middle_initial',
        'sex',
        'birthday',
        'name',
        'email',
        'oauth_provider',
        'oauth_provider_user_id',
        'phone',
        'status',
        'is_suspended',
        'government_id',
        'email_verified_at',
        'phone_verified_at',
        'verification_required_at',
        'password',
    ];

    /**
     * Fields hidden from serialization.
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Automatic data conversion.
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'phone_verified_at' => 'datetime',
            'verification_required_at' => 'datetime',
            'birthday' => 'date',
            'password' => 'hashed',
            'is_suspended' => 'boolean',
        ];
    }

    public function accountVerifications(): HasMany
    {
        return $this->hasMany(AccountVerification::class);
    }

    public function riderActivationToken(): HasOne
    {
        return $this->hasOne(RiderActivationToken::class);
    }

    public function requiresContactVerification(): bool
    {
        return $this->verification_required_at !== null;
    }

    public function hasVerifiedContacts(): bool
    {
        if (! $this->requiresContactVerification()) {
            return true;
        }

        if (! $this->hasRole('rider')) return $this->email_verified_at !== null;

        // An activation link used to set email_verified_at without an OTP.
        // Require a consumed challenge from the current verification period.
        foreach (['email' => $this->email_verified_at, 'sms' => $this->phone_verified_at] as $channel => $verifiedAt) {
            if ($verifiedAt && $verifiedAt->gte($this->verification_required_at)
                && $this->accountVerifications()->where('channel', $channel)
                    ->where('verified_at', '>=', $this->verification_required_at)->exists()) return true;
        }
        return false;
    }

    /**
     * New role architecture.
     */
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class);
    }

    /**
     * Check a role while supporting both:
     * - current legacy users.role
     * - future roles / role_user tables
     */
    public function hasRole(string $role): bool
    {
        // Existing production role system.
        if (($this->role ?? null) === $role) {
            return true;
        }

        return in_array($role, $this->pivotRoleNames(), true);
    }

    /** @var array<int, string>|null Pivot role names, loaded once per model instance. */
    private ?array $pivotRoleNamesCache = null;

    /**
     * Role names from the roles/role_user pivot. Cached per instance so a
     * request that checks several roles costs one query instead of three
     * round-trips per check (two schema lookups + one exists()).
     */
    public function pivotRoleNames(): array
    {
        if ($this->pivotRoleNamesCache !== null) {
            return $this->pivotRoleNamesCache;
        }
        if (! $this->exists) {
            return [];
        }
        $available = \App\Support\SchemaFlags::has('pivot-roles', fn () => Schema::hasTable('roles') && Schema::hasTable('role_user'));
        if (! $available) {
            return $this->pivotRoleNamesCache = [];
        }

        return $this->pivotRoleNamesCache = $this->relationLoaded('roles')
            ? $this->roles->pluck('name')->all()
            : $this->roles()->pluck('roles.name')->all();
    }

    /** Clear cached role names after roles are attached/detached on this instance. */
    public function forgetCachedRoles(): static
    {
        $this->pivotRoleNamesCache = null;
        $this->unsetRelation('roles');

        return $this;
    }

    public function refresh()
    {
        $this->pivotRoleNamesCache = null;

        return parent::refresh();
    }

    /** Test/support hook: re-check whether pivot role tables exist. */
    public static function resetPivotRoleAvailability(): void
    {
        \App\Support\SchemaFlags::forget();
    }

    public function hasAnyRole(array $roles): bool
    {
        foreach ($roles as $role) {
            if ($this->hasRole($role)) {
                return true;
            }
        }

        return false;
    }

    public function isBuyer(): bool
    {
        return $this->hasRole('buyer');
    }

    public function isSeller(): bool
    {
        return $this->hasRole('seller');
    }

    public function isRider(): bool
    {
        return $this->hasRole('rider');
    }

    public function isLogistics(): bool
    {
        return $this->hasRole('logistics');
    }

    public function isAdmin(): bool
    {
        return $this->hasAnyRole(['admin', 'superadmin']);
    }

    public function applications(): HasMany
    {
        return $this->hasMany(Application::class);
    }

    public function accountStatusEvents(): HasMany
    {
        return $this->hasMany(AccountStatusEvent::class);
    }

    public function accountStatusActions(): HasMany
    {
        return $this->hasMany(AccountStatusEvent::class, 'actor_id');
    }

    public function createdSellerViolations(): HasMany
    {
        return $this->hasMany(SellerViolation::class, 'created_by');
    }

    public function resolvedSellerViolations(): HasMany
    {
        return $this->hasMany(SellerViolation::class, 'resolved_by');
    }

    public function issuedSellerWarnings(): HasMany
    {
        return $this->hasMany(SellerWarning::class, 'issued_by');
    }

    public function sellerComplianceActions(): HasMany
    {
        return $this->hasMany(SellerComplianceEvent::class, 'actor_id');
    }

    public function uploadedSellerViolationEvidence(): HasMany
    {
        return $this->hasMany(SellerViolationEvidence::class, 'uploaded_by');
    }

    public function filedComplaints(): HasMany
    {
        return $this->hasMany(Complaint::class, 'complainant_id');
    }

    public function buyerComplaints(): HasMany
    {
        return $this->hasMany(Complaint::class, 'buyer_id');
    }

    public function assignedComplaints(): HasMany
    {
        return $this->hasMany(Complaint::class, 'assigned_to');
    }

    public function resolvedComplaints(): HasMany
    {
        return $this->hasMany(Complaint::class, 'resolved_by');
    }

    public function complaintEvents(): HasMany
    {
        return $this->hasMany(ComplaintEvent::class, 'actor_id');
    }

    public function uploadedComplaintEvidence(): HasMany
    {
        return $this->hasMany(ComplaintEvidence::class, 'uploaded_by');
    }

    public function createdConversations(): HasMany
    {
        return $this->hasMany(Conversation::class, 'created_by');
    }

    public function conversationParticipations(): HasMany
    {
        return $this->hasMany(ConversationParticipant::class);
    }

    public function sentMessages(): HasMany
    {
        return $this->hasMany(Message::class, 'sender_id');
    }

    public function logisticsProvider(): HasOne
    {
        return $this->hasOne(LogisticsProvider::class);
    }

    /**
     * Legacy cart relationship.
     *
     * Keep this until routes/views have been migrated
     * to the new carts table architecture.
     */
    public function cartItems(): HasMany
    {
        return $this->hasMany(CartItem::class);
    }

    /**
     * New cart architecture.
     */
    public function cart(): HasOne
    {
        return $this->hasOne(Cart::class);
    }

    public function wishlistItems(): HasMany
    {
        return $this->hasMany(WishlistItem::class);
    }

    public function sellers(): HasMany
    {
        return $this->hasMany(Seller::class);
    }

    public function addresses(): HasMany
    {
        return $this->hasMany(Address::class);
    }

    public function rider(): HasOne
    {
        return $this->hasOne(Rider::class);
    }

    public function buyerOrders(): HasMany
    {
        return $this->hasMany(
            Order::class,
            'buyer_id'
        );
    }

    public function getFullNameAttribute(): string
    {
        return trim(
            ($this->first_name ?? '').' '.
            ($this->last_name ?? '')
        );
    }
}
