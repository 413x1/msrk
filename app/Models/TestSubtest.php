<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class TestSubtest extends Model
{
    protected $fillable = ['test_set_id', 'name', 'sort_order', 'minutes', 'question_count', 'difficulty_level_id'];

    /**
     * @return BelongsTo<TestSet, $this>
     */
    public function testSet(): BelongsTo
    {
        return $this->belongsTo(TestSet::class);
    }

    /**
     * @return BelongsTo<DifficultyLevel, $this>
     */
    public function difficultyLevel(): BelongsTo
    {
        return $this->belongsTo(DifficultyLevel::class);
    }

    /**
     * @return BelongsToMany<Question, $this>
     */
    public function questions(): BelongsToMany
    {
        return $this->belongsToMany(Question::class, 'test_subtest_questions')
            ->withPivot('sort_order')->withTimestamps()->orderByPivot('sort_order');
    }
}
