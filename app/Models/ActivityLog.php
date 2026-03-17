<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ActivityLog extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'user_id',
        'action',
        'subject_type',
        'subject_id',
        'data',
        'ip_address',
        'user_agent',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'data' => 'array',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get the user that performed the activity.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the subject model (polymorphic).
     */
    public function subject()
    {
        return $this->morphTo();
    }

    /**
     * Scope to get activities by action.
     */
    public function scopeByAction($query, $action)
    {
        return $query->where('action', $action);
    }

    /**
     * Scope to get activities by user.
     */
    public function scopeByUser($query, $userId)
    {
        return $query->where('user_id', $userId);
    }

    /**
     * Scope to get recent activities.
     */
    public function scopeRecent($query, $hours = 24)
    {
        return $query->where('created_at', '>=', now()->subHours($hours));
    }

    /**
     * Log an activity.
     */
    public static function log($action, $subject = null, $data = [], $user = null): self
    {
        return self::create([
            'user_id' => $user?->id,
            'action' => $action,
            'subject_type' => $subject ? get_class($subject) : null,
            'subject_id' => $subject?->id,
            'data' => $data,
            'ip_address' => request()?->ip(),
            'user_agent' => request()?->userAgent(),
        ]);
    }

    /**
     * Log order placed activity.
     */
    public static function logOrderPlaced($order, $user = null): self
    {
        return self::log('order_placed', $order, [
            'order_id' => $order->id,
            'total' => $order->total,
            'currency' => $order->currency,
            'items_count' => $order->total_items,
        ], $user);
    }

    /**
     * Log payment completed activity.
     */
    public static function logPaymentCompleted($order, $amount, $user = null): self
    {
        return self::log('payment_completed', $order, [
            'order_id' => $order->id,
            'amount' => $amount,
            'currency' => $order->currency,
        ], $user);
    }

    /**
     * Log product created activity.
     */
    public static function logProductCreated($product, $user = null): self
    {
        return self::log('product_created', $product, [
            'product_id' => $product->id,
            'product_name' => $product->name,
            'vendor_id' => $product->vendor_id,
        ], $user);
    }

    /**
     * Log vendor registered activity.
     */
    public static function logVendorRegistered($vendorStore, $user = null): self
    {
        return self::log('vendor_registered', $vendorStore, [
            'vendor_id' => $vendorStore->id,
            'vendor_name' => $vendorStore->name,
        ], $user);
    }

    /**
     * Log user registered activity.
     */
    public static function logUserRegistered($user, $data = []): self
    {
        return self::log('user_registered', $user, array_merge([
            'user_id' => $user->id,
            'email' => $user->email,
            'role' => $user->role,
        ], $data), $user);
    }

    /**
     * Log review created activity.
     */
    public static function logReviewCreated($review, $user = null): self
    {
        return self::log('review_created', $review, [
            'review_id' => $review->id,
            'product_id' => $review->product_id,
            'rating' => $review->rating,
            'verified_purchase' => $review->is_verified_purchase,
        ], $user);
    }

    /**
     * Log order status updated activity.
     */
    public static function logOrderStatusUpdated($order, $oldStatus, $newStatus, $user = null): self
    {
        return self::log('order_status_updated', $order, [
            'order_id' => $order->id,
            'old_status' => $oldStatus,
            'new_status' => $newStatus,
        ], $user);
    }

    /**
     * Get formatted action name.
     */
    public function getFormattedActionAttribute(): string
    {
        return match($this->action) {
            'order_placed' => 'Order Placed',
            'payment_completed' => 'Payment Completed',
            'product_created' => 'Product Created',
            'vendor_registered' => 'Vendor Registered',
            'user_registered' => 'User Registered',
            'review_created' => 'Review Created',
            'order_status_updated' => 'Order Status Updated',
            'order_shipped' => 'Order Shipped',
            'order_delivered' => 'Order Delivered',
            'order_cancelled' => 'Order Cancelled',
            'vendor_order_confirmed' => 'Vendor Order Confirmed',
            'vendor_order_shipped' => 'Vendor Order Shipped',
            default => ucfirst(str_replace('_', ' ', $this->action)),
        };
    }

    /**
     * Get activity description.
     */
    public function getDescriptionAttribute(): string
    {
        $action = $this->formatted_action;
        $subject = $this->subject;

        if ($subject) {
            $subjectName = match($this->subject_type) {
                'App\\Models\\Order' => "Order #{$subject->id}",
                'App\\Models\\Product' => "Product: {$subject->name}",
                'App\\Models\\VendorStore' => "Vendor: {$subject->name}",
                'App\\Models\\Review' => "Review for Product #{$subject->product_id}",
                'App\\Models\\User' => "User: {$subject->name}",
                default => 'Unknown',
            };

            return "{$action} - {$subjectName}";
        }

        return $action;
    }

    /**
     * Get relative time for activity.
     */
    public function getTimeAgoAttribute(): string
    {
        return $this->created_at->diffForHumans();
    }
}
