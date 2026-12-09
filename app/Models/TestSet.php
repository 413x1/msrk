<?php

namespace App\Models;

use App\Enums\ContentStatus;
use App\Enums\SelectionMode;
use App\Enums\TestSetType;
use App\Enums\TimerMode;
use App\Models\Concerns\HasAccessCategories;
use Database\Factories\TestSetFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class TestSet extends Model
{
    use HasAccessCategories;

    /** @use HasFactory<TestSetFactory> */
    use HasFactory;

    protected $fillable = [
        'owner_id', 'exam_category_id', 'type', 'title', 'description', 'timer_mode', 'total_minutes',
        'selection_mode', 'max_attempts', 'linkable_type', 'linkable_id', 'status', 'review_note',
    ];

    protected function casts(): array
    {
        return [
            'type' => TestSetType::class,
            'timer_mode' => TimerMode::class,
            'selection_mode' => SelectionMode::class,
            'status' => ContentStatus::class,
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    /**
     * @return BelongsTo<ExamCategory, $this>
     */
    public function examCategory(): BelongsTo
    {
        return $this->belongsTo(ExamCategory::class);
    }

    /**
     * @return HasMany<TestSubtest, $this>
     */
    public function subtests(): HasMany
    {
        return $this->hasMany(TestSubtest::class)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * @return HasMany<TestAttempt, $this>
     */
    public function attempts(): HasMany
    {
        return $this->hasMany(TestAttempt::class);
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function linkable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopePublished(Builder $query): void
    {
        $query->where('status', ContentStatus::Terbit);
    }

    public function durationMinutes(): int
    {
        return $this->timer_mode === TimerMode::Overall
            ? (int) $this->total_minutes
            : (int) $this->subtests->sum('minutes');
    }
}
