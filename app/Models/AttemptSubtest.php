<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttemptSubtest extends Model
{
    protected $fillable = ['test_attempt_id', 'test_subtest_id', 'started_at', 'deadline_at', 'score'];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'deadline_at' => 'datetime',
            'score' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<TestSubtest, $this>
     */
    public function subtest(): BelongsTo
    {
        return $this->belongsTo(TestSubtest::class, 'test_subtest_id');
    }
}
