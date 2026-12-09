<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Discussion extends Model
{
    protected $fillable = ['user_id', 'discussable_type', 'discussable_id', 'parent_id', 'body', 'image_path', 'is_best_answer', 'is_hidden'];

    protected function casts(): array
    {
        return ['is_best_answer' => 'boolean', 'is_hidden' => 'boolean'];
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
    public function discussable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @return BelongsTo<self, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /**
     * @return HasMany<self, $this>
     */
    public function replies(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('created_at');
    }

    /** Course the discussion belongs to (via material or subject). */
    public function course(): ?Course
    {
        $d = $this->parent_id ? $this->parent?->discussable : $this->discussable;

        return match (true) {
            $d instanceof Material => $d->subject->course,
            $d instanceof Subject => $d->course,
            default => null,
        };
    }
}
