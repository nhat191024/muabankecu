<?php

namespace App\Filament\Schemas;

use App\Models\Product;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;

class ImageUpload
{
    /**
     * The largest accepted image, in kilobytes.
     */
    public const int MAX_KILOBYTES = 5120;

    public static function make(string $name, string $collection): SpatieMediaLibraryFileUpload
    {
        return SpatieMediaLibraryFileUpload::make($name)
            ->collection($collection)
            ->acceptedFileTypes(Product::IMAGE_MIME_TYPES)
            ->maxSize(self::MAX_KILOBYTES)
            ->conversion('thumb')
            ->visibility('public');
    }
}
