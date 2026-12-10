<?php

namespace App\Services;

/**
 * Absolute addresses for what search engines and social networks read. They are built
 * from APP_URL, never from the host the request came in on.
 */
class SiteUrl
{
    /**
     * @param  string  $url  A path on this site, or a link to it whose host is replaced.
     */
    public static function to(string $url): string
    {
        $path = preg_replace('~^https?://[^/?#]*~i', '', $url);

        return rtrim((string) config('app.url'), '/').'/'.ltrim((string) $path, '/');
    }
}
