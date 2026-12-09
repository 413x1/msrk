<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Subject extends Model
{
    protected $fillable = ['course_id', 'title', 'sort_order'];

    /**
     * @return BelongsTo<Course, $this>
     */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    /**
     * @return HasMany<Material, $this>
     */
    public function materials(): HasMany
    {
        return $this->hasMany(Material::class)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * @return MorphMany<Discussion, $this>
     */
    public function discussions(): MorphMany
    {
        return $this->morphMany(Discussion::class, 'discussable');
    }

    /**
     * @return MorphMany<TestSet, $this>
     */
    public function testSets(): MorphMany
    {
        return $this->morphMany(TestSet::class, 'linkable');
    }
}
