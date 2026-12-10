<?php

namespace App\Services;

use App\Models\Post;
use App\Models\Setting;

/**
 * The schema.org descriptions search engines read. Products are left out on purpose:
 * Google wants a price or reviews for them, and the site has neither.
 */
class StructuredData
{
    /**
     * @return array<string, mixed>
     */
    public static function organization(): array
    {
        $logo = SiteImages::logoPath();

        return array_filter([
            '@context' => 'https://schema.org',
            // A local business has to have a place people can go to.
            '@type' => filled(Setting::valueOf('address')) ? 'LocalBusiness' : 'Organization',
            'name' => Setting::siteName(),
            'url' => SiteUrl::to('/'),
            'telephone' => Setting::valueOf('hotline'),
            'email' => Setting::valueOf('email'),
            'address' => Setting::valueOf('address'),
            'logo' => $logo === null ? null : SiteUrl::to($logo),
        ], filled(...));
    }

    /**
     * @param  array<int, array{label: string, url?: string|null}>  $trail  The way after the home page.
     * @return array<string, mixed>
     */
    public static function breadcrumbs(array $trail): array
    {
        $items = [['label' => 'Trang chủ', 'url' => '/'], ...array_values($trail)];
        $list = [];

        foreach ($items as $index => $item) {
            $list[] = array_filter([
                '@type' => 'ListItem',
                'position' => $index + 1,
                'name' => $item['label'],
                // The last item is the page itself and carries no link.
                'item' => isset($item['url']) ? SiteUrl::to($item['url']) : null,
            ]);
        }

        return [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => $list,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function article(Post $post): array
    {
        $image = SiteImages::shareUrl($post);
        $logo = SiteImages::logoPath();

        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'NewsArticle',
            'headline' => $post->title,
            'image' => $image === null ? null : [$image],
            'datePublished' => $post->published_at?->toAtomString(),
            'dateModified' => $post->updated_at?->toAtomString(),
            'mainEntityOfPage' => SiteUrl::to((string) $post->publicPath()),
            'publisher' => array_filter([
                '@type' => 'Organization',
                'name' => Setting::siteName(),
                'url' => SiteUrl::to('/'),
                'logo' => $logo === null ? null : SiteUrl::to($logo),
            ]),
        ]);
    }
}
