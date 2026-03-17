<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductImage extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'product_id',
        'path',
        'alt_text',
        'title',
        'is_primary',
        'sort_order',
        'width',
        'height',
        'size',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'is_primary' => 'boolean',
        'sort_order' => 'integer',
        'width' => 'integer',
        'height' => 'integer',
        'size' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get the product that owns the image.
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Get the full URL for the image.
     */
    public function getUrlAttribute(): string
    {
        return asset('storage/' . $this->path);
    }

    /**
     * Get the thumbnail URL (could implement image resizing here).
     */
    public function getThumbnailUrlAttribute(): string
    {
        // For now, return the same URL. In production, you might implement
        // image processing to create thumbnails
        return $this->url;
    }

    /**
     * Get the medium-sized image URL.
     */
    public function getMediumUrlAttribute(): string
    {
        // For now, return the same URL. In production, you might implement
        // image processing to create medium-sized images
        return $this->url;
    }

    /**
     * Get the large image URL.
     */
    public function getLargeUrlAttribute(): string
    {
        return $this->url;
    }

    /**
     * Set this image as primary.
     */
    public function setAsPrimary(): void
    {
        // Remove primary flag from all other images of this product
        static::where('product_id', $this->product_id)
            ->where('id', '!=', $this->id)
            ->update(['is_primary' => false]);

        // Set this image as primary
        $this->update(['is_primary' => true]);
    }

    /**
     * Scope to get only primary images.
     */
    public function scopePrimary($query)
    {
        return $query->where('is_primary', true);
    }

    /**
     * Scope to get only secondary images.
     */
    public function scopeSecondary($query)
    {
        return $query->where('is_primary', false);
    }

    /**
     * Scope to order by sort order.
     */
    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order');
    }

    /**
     * Get the file size in human-readable format.
     */
    public function getFormattedSizeAttribute(): string
    {
        if (!$this->size) {
            return 'Unknown';
        }

        $bytes = $this->size;
        $units = ['B', 'KB', 'MB', 'GB'];
        
        for ($i = 0; $bytes > 1024 && $i < count($units) - 1; $i++) {
            $bytes /= 1024;
        }
        
        return round($bytes, 2) . ' ' . $units[$i];
    }

    /**
     * Get the image dimensions as a string.
     */
    public function getDimensionsAttribute(): string
    {
        if (!$this->width || !$this->height) {
            return 'Unknown';
        }

        return $this->width . 'x' . $this->height;
    }

    /**
     * Check if the image is square.
     */
    public function isSquare(): bool
    {
        return $this->width && $this->height && $this->width === $this->height;
    }

    /**
     * Check if the image is landscape.
     */
    public function isLandscape(): bool
    {
        return $this->width && $this->height && $this->width > $this->height;
    }

    /**
     * Check if the image is portrait.
     */
    public function isPortrait(): bool
    {
        return $this->width && $this->height && $this->width < $this->height;
    }

    /**
     * Get the aspect ratio.
     */
    public function getAspectRatioAttribute(): ?float
    {
        if (!$this->width || !$this->height || $this->height === 0) {
            return null;
        }

        return $this->width / $this->height;
    }

    /**
     * Boot the model to handle primary image logic.
     */
    protected static function boot()
    {
        parent::boot();

        // When creating a new image, if it's the first image, make it primary
        static::creating(function ($image) {
            if ($image->is_primary) {
                // Remove primary flag from existing images
                static::where('product_id', $image->product_id)
                    ->update(['is_primary' => false]);
            }
        });

        // When updating an image to be primary, remove primary from others
        static::updating(function ($image) {
            if ($image->isDirty('is_primary') && $image->is_primary) {
                static::where('product_id', $image->product_id)
                    ->where('id', '!=', $image->id)
                    ->update(['is_primary' => false]);
            }
        });
    }
}
