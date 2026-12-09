<?php

namespace App\Models\Concerns;

use App\Enums\AccessCategory as AccessCategoryEnum;
use App\Models\AccessCategory;
use Illuminate\Database\Eloquent\Relations\MorphMany;

trait HasAccessCategories
{
    /**
     * @return MorphMany<AccessCategory, $this>
     */
    public function accessCategories(): MorphMany
    {
        return $this->morphMany(AccessCategory::class, 'categorizable');
    }

    /**
     * @return array<int, string>
     */
    public function accessCategoryValues(): array
    {
        return $this->accessCategories->pluck('category')->map(fn ($c) => $c instanceof AccessCategoryEnum ? $c->value : $c)->all();
    }

    public function hasAccessCategory(AccessCategoryEnum $category): bool
    {
        return in_array($category->value, $this->accessCategoryValues(), true);
    }

    /**
     * @param  array<int, string>  $categories
     */
    public function syncAccessCategories(array $categories): void
    {
        $categories = array_values(array_unique(array_intersect($categories, AccessCategoryEnum::values())));
        $this->accessCategories()->whereNotIn('category', $categories)->delete();
        foreach ($categories as $category) {
            $this->accessCategories()->firstOrCreate(['category' => $category]);
        }
        $this->unsetRelation('accessCategories');
    }
}
