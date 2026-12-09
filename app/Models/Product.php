<?php

namespace App\Models;

use App\Enums\PriceStatus;
use App\Enums\ProductType;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory;

    protected $fillable = ['type', 'title', 'description', 'price', 'proposed_price', 'price_status', 'created_by', 'is_active'];

    protected function casts(): array
    {
        return [
            'type' => ProductType::class,
            'price_status' => PriceStatus::class,
            'is_active' => 'boolean',
            'price' => 'integer',
            'proposed_price' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return HasMany<ProductItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(ProductItem::class);
    }

    /**
     * @return HasMany<Order, $this>
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /**
     * Products a buyer can purchase: active and with an approved price (BR-43).
     *
     * @param  Builder<self>  $query
     */
    public function scopePurchasable(Builder $query): void
    {
        $query->where('is_active', true)->whereNotNull('price');
    }

    public function isPurchasable(): bool
    {
        return $this->is_active && $this->price !== null;
    }

    public function isSubscription(): bool
    {
        return in_array($this->type, [ProductType::Monthly, ProductType::Yearly], true);
    }
}
