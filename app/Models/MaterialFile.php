<?php

namespace App\Models;

use App\Enums\FileKind;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MaterialFile extends Model
{
    protected $fillable = ['material_id', 'kind', 'original_name', 'r2_path', 'size_bytes'];

    protected function casts(): array
    {
        return ['kind' => FileKind::class];
    }

    /**
     * @return BelongsTo<Material, $this>
     */
    public function material(): BelongsTo
    {
        return $this->belongsTo(Material::class);
    }
}
