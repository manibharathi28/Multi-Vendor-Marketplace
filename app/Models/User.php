<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, HasRoles;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Get the vendor store associated with the user.
     */
    public function vendorStore(): HasOne
    {
        return $this->hasOne(VendorStore::class);
    }

    /**
     * Check if user has a vendor store.
     */
    public function hasVendorStore(): bool
    {
        return $this->vendorStore()->exists();
    }

    /**
     * Get user's vendor store (create if doesn't exist for vendors).
     */
    public function getVendorStore()
    {
        return $this->vendorStore;
    }

    /**
     * Get the user's cart.
     */
    public function cart(): HasOne
    {
        return $this->hasOne(Cart::class);
    }

    /**
     * Get the user's orders.
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /**
     * Get user's cart or create a new one.
     */
    public function getOrCreateCart(): Cart
    {
        return $this->cart ?? $this->cart()->create();
    }

    /**
     * Get user's active orders.
     */
    public function activeOrders(): HasMany
    {
        return $this->orders()->whereIn('status', ['pending', 'confirmed', 'shipped']);
    }

    /**
     * Get user's delivered orders.
     */
    public function deliveredOrders(): HasMany
    {
        return $this->orders()->where('status', 'delivered');
    }

    /**
     * Get user's cancelled orders.
     */
    public function cancelledOrders(): HasMany
    {
        return $this->orders()->where('status', 'cancelled');
    }

    /**
     * Get user's total spent amount.
     */
    public function getTotalSpentAttribute(): float
    {
        return $this->orders()->where('status', 'delivered')->sum('total');
    }

    /**
     * Get user's total number of orders.
     */
    public function getTotalOrdersCountAttribute(): int
    {
        return $this->orders()->count();
    }

    /**
     * Get user's cart items count.
     */
    public function getCartItemsCountAttribute(): int
    {
        return $this->cart ? $this->cart->total_items : 0;
    }

    /**
     * Get user's cart total.
     */
    public function getCartTotalAttribute(): float
    {
        return $this->cart ? $this->cart->total : 0;
    }

    /**
     * Check if user has items in cart.
     */
    public function hasItemsInCart(): bool
    {
        return $this->cart && !$this->cart->isEmpty();
    }

    /**
     * Check if user is a buyer (has cart functionality).
     */
    public function isBuyer(): bool
    {
        return $this->hasRole('buyer');
    }

    /**
     * Check if user is a vendor (has store functionality).
     */
    public function isVendor(): bool
    {
        return $this->hasRole('vendor');
    }

    /**
     * Check if user is an admin.
     */
    public function isAdmin(): bool
    {
        return $this->hasRole('admin');
    }

    /**
     * Get user's role for UI display.
     */
    public function getRoleDisplayAttribute(): string
    {
        if ($this->isAdmin()) {
            return 'Administrator';
        } elseif ($this->isVendor()) {
            return 'Vendor';
        } elseif ($this->isBuyer()) {
            return 'Buyer';
        }
        
        return 'User';
    }

    /**
     * Get user's dashboard route based on role.
     */
    public function getDashboardRouteAttribute(): string
    {
        if ($this->isAdmin()) {
            return route('admin.dashboard');
        } elseif ($this->isVendor()) {
            return route('vendor.dashboard');
        } elseif ($this->isBuyer()) {
            return route('buyer.dashboard');
        }
        
        return route('dashboard');
    }
}
