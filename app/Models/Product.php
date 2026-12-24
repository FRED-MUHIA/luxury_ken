<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'category_id', 'brand_id', 'sku', 'name', 'slug', 'short_description', 'description', 'shipping_information',
        'price', 'sale_price', 'stock_quantity', 'average_rating', 'sold_count', 'product_type',
        'featured', 'status', 'published_at',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'sale_price' => 'decimal:2',
        'average_rating' => 'decimal:2',
        'featured' => 'boolean',
        'published_at' => 'datetime',
    ];

    protected $appends = ['effective_price', 'discount_percent', 'stock_status', 'primary_image'];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderByDesc('is_primary')->orderBy('sort_order');
    }

    public function specifications(): HasMany
    {
        return $this->hasMany(ProductSpecification::class)->orderBy('sort_order');
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class)->orderBy('size');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function flashSales(): HasMany
    {
        return $this->hasMany(FlashSale::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'active');
    }

    protected function effectivePrice(): Attribute
    {
        return Attribute::get(fn () => (float) ($this->sale_price ?: $this->price));
    }

    protected function discountPercent(): Attribute
    {
        return Attribute::get(function () {
            if (! $this->sale_price || (float) $this->price <= 0) {
                return 0;
            }

            return (int) round((1 - ((float) $this->sale_price / (float) $this->price)) * 100);
        });
    }

    protected function stockStatus(): Attribute
    {
        return Attribute::get(fn () => $this->stock_quantity > 0 ? 'In Stock' : 'Out of Stock');
    }

    protected function primaryImage(): Attribute
    {
        return Attribute::get(fn () => $this->images->first()?->image_path);
    }
}
