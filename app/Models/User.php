<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Auth\Passwords\CanResetPassword;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Log;
use Laravel\Sanctum\HasApiTokens;
use App\Models\PushSubscription;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasFactory, Notifiable, CanResetPassword, SoftDeletes, HasApiTokens;

    protected $fillable = [
        "name", "email", "password", "phone", "address", "role", "is_active",
        "profile_image", "permissions",
    ];

    protected $hidden = [
        "password", "remember_token", "two_factor_secret", "two_factor_recovery_codes",
    ];

    protected function casts(): array
    {
        return [
            "email_verified_at" => "datetime",
            "password" => "hashed",
            "is_active" => "boolean",
            "permissions" => "array",
            "two_factor_secret" => "encrypted",
            "two_factor_confirmed_at" => "datetime",
        ];
    }

    public function hasTwoFactorEnabled(): bool
    {
        return filled($this->two_factor_secret) && $this->two_factor_confirmed_at !== null;
    }

    public function isSuperadmin(): bool
    {
        return $this->role === "superadmin";
    }

    /**
     * Whether this staff account can be edited, reset, deactivated, recovered,
     * or deleted by the given actor. Superadmins may manage other superadmins;
     * nobody may destroy their own account through these staff tools.
     */
    public function canBeManagedBy(User $actor): bool
    {
        if ($this->id === $actor->id) {
            return false;
        }

        if ($this->isSuperadmin()) {
            return $actor->isSuperadmin();
        }

        return $actor->isSuperadmin() || $actor->hasPermission('manage_users');
    }

    public function isLastActiveSuperadmin(): bool
    {
        return \App\Support\SuperadminStepUp::isLastActive($this);
    }

    public function isAdmin(): bool
    {
        return in_array($this->role, ["superadmin", "admin"]);
    }

    public function isAgent(): bool
    {
        return $this->role === "agent";
    }

    public function isCustomer(): bool
    {
        return $this->role === "customer";
    }

    public function isAdminOrAgent(): bool
    {
        return in_array($this->role, ["superadmin", "admin", "agent"]);
    }

    /**
     * Send the email verification notification using the branded template.
     */
    public function sendEmailVerificationNotification(): void
    {
        $this->deliverEmailVerificationNotification();
    }

    public function deliverEmailVerificationNotification(): bool
    {
        try {
            $this->notify(new \App\Notifications\VerifyEmail);

            return true;
        } catch (\Throwable $e) {
            Log::warning('Failed to send verification email to '.$this->email.': '.$e->getMessage());

            return false;
        }
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function processedOrders(): HasMany
    {
        return $this->hasMany(Order::class, 'processed_by');
    }

    public function complaints(): HasMany
    {
        return $this->hasMany(OrderComplaint::class);
    }

    public function complaintReplies(): HasMany
    {
        return $this->hasMany(ComplaintReply::class);
    }

    public function favorites(): HasMany
    {
        return $this->hasMany(Favorite::class);
    }

    public function cartItems(): HasMany
    {
        return $this->hasMany(CartItem::class);
    }

    public function pushSubscriptions(): HasMany
    {
        return $this->hasMany(PushSubscription::class);
    }

    public function devicePushTokens(): HasMany
    {
        return $this->hasMany(DevicePushToken::class);
    }

    public function wantsPushNotifications(): bool
    {
        return $this->pushSubscriptions()->exists() || $this->devicePushTokens()->exists();
    }

    public function getFavoriteItemIds(): array
    {
        return $this->favorites()->pluck('item_id')->toArray();
    }

    public function getPurchasedItemIds(): array
    {
        return OrderItem::whereHas('order', function ($q) {
            $q->where('user_id', $this->id)
              ->whereIn('status', ['delivered', 'completed']);
        })->pluck('item_id')->toArray();
    }

    public function getPurchasedCategoryIds(): array
    {
        return Item::whereIn('id', $this->getPurchasedItemIds())
            ->distinct()->pluck('category_id')->toArray();
    }

    public const PERMISSIONS = [
        'process_orders',
        'modify_items',
        'manage_categories',
        'manage_delivery_locations',
        'manage_bank_accounts',
        'manage_payment_settings',
        'view_sync',
        'manage_users',
        'view_revenue',
        'manage_complaints',
        'manage_discounts',
        'manage_chat',
        'share_whatsapp',
        'reverse_orders',
        'restore_cancelled_orders',
    ];

    public function hasPermission(string $permission): bool
    {
        if ($this->isSuperadmin()) {
            return true;
        }

        $value = ($this->permissions ?? [])[$permission] ?? false;

        // Stored values can be real booleans or the strings "0" and "1"
        // from a checkbox. A plain (bool) cast treats "0" as true.
        return filter_var($value, FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * The checkboxes the admin left ticked. An unticked box is absent from
     * the request, so this must not fall back to the role's default set.
     */
    public static function permissionsFromInput(array $submitted): array
    {
        $permissions = [];

        foreach (self::PERMISSIONS as $key) {
            $permissions[$key] = filter_var($submitted[$key] ?? false, FILTER_VALIDATE_BOOLEAN);
        }

        return $permissions;
    }

    /**
     * Shop WhatsApp share is for staff only, and only when that permission is on.
     */
    public function canShareItemsOnWhatsapp(): bool
    {
        return $this->isAdminOrAgent() && $this->hasPermission('share_whatsapp');
    }

    /**
     * Active staff who are allowed to action an order: any superadmin, plus
     * admins and agents that were granted the process_orders permission. This
     * mirrors the `can:process_orders` middleware guarding the order routes.
     */
    public function scopeCanProcessOrders(Builder $query): Builder
    {
        return $query->where('is_active', true)
            ->whereIn('role', ['superadmin', 'admin', 'agent'])
            ->where(function (Builder $q) {
                $q->where('role', 'superadmin')
                    ->orWhere('permissions->process_orders', true);
            });
    }

    /**
     * Recipients for order-arrival and order-changed browser notifications.
     */
    public static function orderAlertRecipients()
    {
        return static::query()->canProcessOrders()->get();
    }

    public function getDefaultPermissions(): array
    {
        return match ($this->role) {
            'superadmin' => [
                'process_orders' => true,
                'modify_items' => true,
                'manage_categories' => true,
                'manage_delivery_locations' => true,
                'manage_bank_accounts' => true,
                'manage_payment_settings' => true,
                'view_sync' => true,
                'manage_users' => true,
                'view_revenue' => true,
                'manage_complaints' => true,
                'manage_discounts' => true,
                'manage_chat' => true,
                'share_whatsapp' => true,
                'reverse_orders' => true,
                'restore_cancelled_orders' => true,
            ],
            'admin' => [
                'process_orders' => true,
                'modify_items' => true,
                'manage_categories' => true,
                'manage_delivery_locations' => true,
                'manage_bank_accounts' => false,
                'manage_payment_settings' => true,
                'view_sync' => true,
                'manage_users' => false,
                'view_revenue' => true,
                'manage_complaints' => true,
                'manage_discounts' => true,
                'manage_chat' => true,
                'share_whatsapp' => true,
                'reverse_orders' => false,
                'restore_cancelled_orders' => false,
            ],
            'agent' => [
                'process_orders' => true,
                'modify_items' => false,
                'manage_categories' => false,
                'manage_delivery_locations' => false,
                'manage_bank_accounts' => false,
                'manage_payment_settings' => false,
                'view_sync' => false,
                'manage_users' => false,
                'view_revenue' => false,
                'manage_complaints' => true,
                'manage_discounts' => false,
                'manage_chat' => true,
                'share_whatsapp' => true,
                'reverse_orders' => false,
                'restore_cancelled_orders' => false,
            ],
            default => [],
        };
    }
}