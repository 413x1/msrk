<?php

namespace App\Models;

use App\Enums\AccessCategory as AccessCategoryEnum;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class AccessCategory extends Model
{
    protected $fillable = ['categorizable_type', 'categorizable_id', 'category'];

    protected function casts(): array
    {
        return ['category' => AccessCategoryEnum::class];
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function categorizable(): MorphTo
    {
        return $this->morphTo();
    }
}
