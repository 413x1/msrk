<?php

namespace App\Models;

use App\Enums\ContentStatus;
use App\Models\Concerns\HasAccessCategories;
use Database\Factories\CourseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Course extends Model
{
    use HasAccessCategories;

    /** @use HasFactory<CourseFactory> */
    use HasFactory;

    protected $fillable = ['exam_category_id', 'title', 'description', 'is_sequential', 'status'];

    protected function casts(): array
    {
        return [
            'is_sequential' => 'boolean',
            'status' => ContentStatus::class,
        ];
    }

    /**
     * @return BelongsTo<ExamCategory, $this>
     */
    public function examCategory(): BelongsTo
    {
        return $this->belongsTo(ExamCategory::class);
    }

    /**
     * @return BelongsToMany<User, $this>
     */
    public function teachers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'course_teachers')->withTimestamps();
    }

    /**
     * @return HasMany<Subject, $this>
     */
    public function subjects(): HasMany
    {
        return $this->hasMany(Subject::class)->orderBy('sort_order');
    }

    /**
     * @return HasManyThrough<Material, Subject, $this>
     */
    public function materials(): HasManyThrough
    {
        return $this->hasManyThrough(Material::class, Subject::class);
    }

    /**
     * @return MorphMany<TestSet, $this>
     */
    public function testSets(): MorphMany
    {
        return $this->morphMany(TestSet::class, 'linkable');
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopePublished(Builder $query): void
    {
        $query->where('status', ContentStatus::Terbit);
    }

    public function hasTeacher(User $user): bool
    {
        return $this->teachers()->whereKey($user->id)->exists();
    }

    /**
     * Ordered list of published material ids across all subjects.
     *
     * @return array<int, int>
     */
    public function orderedPublishedMaterialIds(): array
    {
        return Material::query()
            ->join('subjects', 'subjects.id', '=', 'materials.subject_id')
            ->where('subjects.course_id', $this->id)
            ->where('materials.status', ContentStatus::Terbit->value)
            ->orderBy('subjects.sort_order')->orderBy('subjects.id')
            ->orderBy('materials.sort_order')->orderBy('materials.id')
            ->pluck('materials.id')->all();
    }
}
