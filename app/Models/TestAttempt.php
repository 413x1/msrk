<?php

namespace App\Models;

use App\Enums\SubmitReason;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TestAttempt extends Model
{
    protected $fillable = ['user_id', 'test_set_id', 'started_at', 'deadline_at', 'submitted_at', 'submit_reason', 'score', 'tab_switch_count'];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'deadline_at' => 'datetime',
            'submitted_at' => 'datetime',
            'submit_reason' => SubmitReason::class,
            'score' => 'decimal:2',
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
     * @return BelongsTo<TestSet, $this>
     */
    public function testSet(): BelongsTo
    {
        return $this->belongsTo(TestSet::class);
    }

    /**
     * @return HasMany<AttemptQuestion, $this>
     */
    public function questions(): HasMany
    {
        return $this->hasMany(AttemptQuestion::class)->orderBy('sort_order');
    }

    /**
     * @return HasMany<AttemptSubtest, $this>
     */
    public function subtests(): HasMany
    {
        return $this->hasMany(AttemptSubtest::class);
    }

    /**
     * @return HasMany<AttemptAnswer, $this>
     */
    public function answers(): HasMany
    {
        return $this->hasMany(AttemptAnswer::class);
    }

    public function isSubmitted(): bool
    {
        return $this->submitted_at !== null;
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeOpen(Builder $query): void
    {
        $query->whereNull('submitted_at');
    }
}
