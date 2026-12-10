<?php

namespace App\Models\Concerns;

use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\MediaCollection;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

trait HasOptimizedImages
{
    use InteractsWithMedia;

    /** @var list<string> */
    public const array IMAGE_MIME_TYPES = ['image/jpeg', 'image/png', 'image/webp'];

    /**
     * The WebP copies made of every image, keyed by name with their longest edge in pixels.
     *
     * @var array<string, int>
     */
    public const array IMAGE_CONVERSION_SIZES = ['thumb' => 400, 'medium' => 800, 'large' => 1600];

    public function registerMediaConversions(?Media $media = null): void
    {
        foreach (self::IMAGE_CONVERSION_SIZES as $name => $size) {
            $this->addMediaConversion($name)
                ->nonQueued()
                ->fit(Fit::Max, $size, $size)
                ->format('webp');
        }

        // The picture of a shared link: Facebook and Zalo are not reliable with WebP.
        $this->addMediaConversion('share')
            ->performOnCollections('og', 'cover', 'images')
            ->nonQueued()
            ->fit(Fit::Max, 1200, 1200)
            // JPG has no transparency, which would otherwise come out black.
            ->background('#ffffff')
            ->format('jpg');
    }

    protected function addImageCollection(string $name): MediaCollection
    {
        // Without a disk here, Filament uploads would go to the private default disk.
        return $this->addMediaCollection($name)
            ->acceptsMimeTypes(self::IMAGE_MIME_TYPES)
            ->useDisk(config('media-library.disk_name'));
    }
}
