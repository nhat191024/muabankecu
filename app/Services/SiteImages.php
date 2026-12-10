<?php

namespace App\Services;

use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * The images that stand for the site and its content outside the page itself.
 */
class SiteImages
{
    /**
     * The collections a shared link takes its picture from, in order of preference.
     *
     * @var list<string>
     */
    private const array SHARE_COLLECTIONS = ['og', 'images', 'cover'];

    /**
     * The logo file dropped into public/images, as a path under public.
     */
    public static function logoPath(): ?string
    {
        return self::firstPublicFile(['images/logo.svg', 'images/logo.png']);
    }

    /**
     * The absolute address of the picture shown when a link to the record is shared.
     */
    public static function shareUrl(?HasMedia $record): ?string
    {
        foreach (self::SHARE_COLLECTIONS as $collection) {
            $media = $record?->getMedia($collection)->first();

            if ($media !== null) {
                return self::mediaUrl($media);
            }
        }

        // Social networks cannot draw an SVG, so only the PNG logo can stand in.
        $file = self::firstPublicFile(['images/og-default.jpg', 'images/logo.png']);

        return $file === null ? null : SiteUrl::to($file);
    }

    /**
     * Images uploaded before the share copy existed fall back to the upload itself.
     */
    private static function mediaUrl(Media $media): string
    {
        $url = $media->getUrl($media->hasGeneratedConversion('share') ? 'share' : '');

        // A disk on another host, such as a CDN, already gives a full address.
        return str_starts_with($url, 'http') ? $url : SiteUrl::to($url);
    }

    /**
     * @param  list<string>  $paths
     */
    private static function firstPublicFile(array $paths): ?string
    {
        foreach ($paths as $path) {
            if (is_file(public_path($path))) {
                return $path;
            }
        }

        return null;
    }
}
