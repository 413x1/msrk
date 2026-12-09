<?php

namespace App\Models;

use Database\Factories\ExamCategoryFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExamCategory extends Model
{
    /** @use HasFactory<ExamCategoryFactory> */
    use HasFactory;

    protected $fillable = ['name', 'description', 'sort_order'];

    /**
     * @return HasMany<Course, $this>
     */
    public function courses(): HasMany
    {
        return $this->hasMany(Course::class);
    }

    /**
     * @return HasMany<TestSet, $this>
     */
    public function testSets(): HasMany
    {
        return $this->hasMany(TestSet::class);
    }
}
