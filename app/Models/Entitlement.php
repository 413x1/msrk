<?php

namespace App\Models;

use App\Enums\EntitlementScope;
use App\Enums\EntitlementSource;
use App\Enums\EntitlementStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Entitlement extends Model
{
    protected $fillable = ['user_id', 'scope', 'item_type', 'item_id', 'source', 'order_id', 'starts_at', 'ends_at', 'status'];

    protected function casts(): array
    {
        return [
            'scope' => EntitlementScope::class,
            'source' => EntitlementSource::class,
            'status' => EntitlementStatus::class,
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function item(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('status', EntitlementStatus::Aktif)->where('ends_at', '>', now());
    }
}
