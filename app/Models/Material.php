<?php

namespace App\Models;

use App\Enums\ContentStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Material extends Model
{
    protected $fillable = ['subject_id', 'author_id', 'title', 'body', 'youtube_url', 'allow_download', 'sort_order', 'status', 'review_note'];

    protected function casts(): array
    {
        return [
            'allow_download' => 'boolean',
            'status' => ContentStatus::class,
        ];
    }

    /**
     * @return BelongsTo<Subject, $this>
     */
    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    /**
     * @return HasMany<MaterialFile, $this>
     */
    public function files(): HasMany
    {
        return $this->hasMany(MaterialFile::class);
    }

    /**
     * @return HasMany<MaterialProgress, $this>
     */
    public function progress(): HasMany
    {
        return $this->hasMany(MaterialProgress::class);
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

    public function youtubeId(): ?string
    {
        if (! $this->youtube_url) {
            return null;
        }
        if (preg_match('~(?:youtu\.be/|youtube\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/|live/))([A-Za-z0-9_-]{11})~', $this->youtube_url, $m)) {
            return $m[1];
        }

        return null;
    }
}
