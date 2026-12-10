<?php

namespace App\Models;

use App\Enums\PageType;
use App\Enums\PublishStatus;
use Database\Factories\PageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property PageType $type
 * @property string $title
 * @property string $slug
 * @property string|null $content
 * @property string|null $area_name
 * @property int|null $cover_media_id
 * @property PublishStatus $status
 * @property string|null $meta_title
 * @property string|null $meta_description
 * @property int|null $og_media_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Media|null $coverMedia
 * @property-read Media|null $ogMedia
 */
#[Fillable([
    'type',
    'title',
    'slug',
    'content',
    'area_name',
    'cover_media_id',
    'status',
    'meta_title',
    'meta_description',
    'og_media_id',
])]
class Page extends Model
{
    /** @use HasFactory<PageFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => PageType::class,
            'status' => PublishStatus::class,
        ];
    }

    /**
     * @return BelongsTo<Media, $this>
     */
    public function coverMedia(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'cover_media_id');
    }

    /**
     * @return BelongsTo<Media, $this>
     */
    public function ogMedia(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'og_media_id');
    }
}
