<?php

namespace App\Models;

use App\Enums\ContentStatus;
use App\Enums\ScoringMode;
use App\Enums\TextFormat;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Question extends Model
{
    protected $fillable = [
        'owner_id', 'question_group_id', 'exam_category_id', 'body', 'image_path', 'difficulty_level_id',
        'scoring_mode', 'text_format', 'explanation', 'explanation_image', 'explanation_video_url', 'status', 'review_note',
    ];

    /** Same default as the column: plain text + LaTeX. */
    protected $attributes = ['text_format' => 'latex'];

    protected function casts(): array
    {
        return [
            'scoring_mode' => ScoringMode::class,
            'text_format' => TextFormat::class,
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
     * @return BelongsTo<QuestionGroup, $this>
     */
    public function group(): BelongsTo
    {
        return $this->belongsTo(QuestionGroup::class, 'question_group_id');
    }

    /**
     * @return BelongsTo<ExamCategory, $this>
     */
    public function examCategory(): BelongsTo
    {
        return $this->belongsTo(ExamCategory::class);
    }

    /**
     * @return BelongsTo<DifficultyLevel, $this>
     */
    public function difficultyLevel(): BelongsTo
    {
        return $this->belongsTo(DifficultyLevel::class);
    }

    /**
     * @return HasMany<QuestionOption, $this>
     */
    public function options(): HasMany
    {
        return $this->hasMany(QuestionOption::class)->orderBy('sort_order');
    }

    public function maxScore(): float
    {
        return (float) $this->options->max('score');
    }
}
