<?php

namespace App\Models;

use App\Models\Concerns\HasOptimizedImages;
use Database\Factories\BannerFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\HasMedia;

/**
 * @property int $id
 * @property string|null $title
 * @property string|null $link_url
 * @property int $sort_order
 * @property bool $is_visible
 */
#[WithoutTimestamps]
#[Fillable(['title', 'link_url', 'sort_order', 'is_visible'])]
class Banner extends Model implements HasMedia
{
    /** @use HasFactory<BannerFactory> */
    use HasFactory, HasOptimizedImages;

    /**
     * The banners to show, in order, each with its image loaded.
     *
     * @return Collection<int, Banner>
     */
    public static function shown(): Collection
    {
        return self::query()
            ->where('is_visible', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->with('media')
            ->get()
            // The form requires an image; one without has nothing to show.
            ->filter(fn (Banner $banner): bool => $banner->getFirstMedia('image') !== null)
            ->values();
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_visible' => 'boolean',
        ];
    }

    public function registerMediaCollections(): void
    {
        $this->addImageCollection('image')->singleFile();
    }
}
