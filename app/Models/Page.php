<?php

namespace App\Models;

use App\Enums\PageType;
use App\Enums\PublishStatus;
use App\Models\Concerns\HasOptimizedImages;
use Database\Factories\PageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Spatie\MediaLibrary\HasMedia;

/**
 * @property int $id
 * @property PageType $type
 * @property string $title
 * @property string $slug
 * @property string|null $content
 * @property string|null $area_name
 * @property PublishStatus $status
 * @property string|null $meta_title
 * @property string|null $meta_description
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'type',
    'title',
    'slug',
    'content',
    'area_name',
    'status',
    'meta_title',
    'meta_description',
])]
class Page extends Model implements HasMedia
{
    /** @use HasFactory<PageFactory> */
    use HasFactory, HasOptimizedImages;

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

    public function registerMediaCollections(): void
    {
        $this->addImageCollection('cover')->singleFile();
        $this->addImageCollection('og')->singleFile();
        $this->addImageCollection('content');
    }
}
