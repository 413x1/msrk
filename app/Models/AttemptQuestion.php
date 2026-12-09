<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttemptQuestion extends Model
{
    protected $fillable = ['test_attempt_id', 'test_subtest_id', 'question_id', 'sort_order', 'option_order'];

    protected function casts(): array
    {
        return ['option_order' => 'array'];
    }

    /**
     * @return BelongsTo<Question, $this>
     */
    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class);
    }

    /**
     * @return BelongsTo<TestSubtest, $this>
     */
    public function subtest(): BelongsTo
    {
        return $this->belongsTo(TestSubtest::class, 'test_subtest_id');
    }
}
