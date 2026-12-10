<?php

namespace App\View\Components\Site;

use App\Models\Setting;
use App\Services\SiteImages;
use App\Services\SiteUrl;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use Spatie\MediaLibrary\HasMedia;

class Head extends Component
{
    public string $siteName;

    public string $fullTitle;

    public string $shareTitle;

    public ?string $canonical = null;

    public ?string $image = null;

    public ?string $gscVerification;

    public ?string $gaId;

    /**
     * @param  int  $pageNumber  The page of a list, which is part of the list's own address.
     * @param  HasMedia|null  $record  Whose picture a shared link shows.
     * @param  bool  $isErrorPage  An error page has no address of its own to index or share.
     */
    public function __construct(
        ?string $title = null,
        public ?string $description = null,
        int $pageNumber = 1,
        public ?string $robots = null,
        public string $ogType = 'website',
        ?HasMedia $record = null,
        public bool $isErrorPage = false,
    ) {
        $this->siteName = Setting::siteName();

        $heading = filled($title) ? $title : null;

        if ($pageNumber > 1) {
            $heading = ($heading ?? $this->siteName).' - Trang '.$pageNumber;
        }

        $this->fullTitle = $heading === null ? $this->siteName : $heading.' - '.$this->siteName;
        $this->shareTitle = $heading ?? $this->siteName;

        if ($isErrorPage) {
            $this->robots = 'noindex';
        } else {
            // Filters and tracking parameters do not make another page, so the query is left out.
            $this->canonical = SiteUrl::to(request()->getPathInfo()).($pageNumber > 1 ? '?page='.$pageNumber : '');
            $this->image = SiteImages::shareUrl($record);
        }

        $this->gscVerification = Setting::valueOf('gsc_verification');
        // The admin panel shares the error pages, and its visits are not the site's.
        $this->gaId = request()->is('admin', 'admin/*') ? null : Setting::valueOf('ga_measurement_id');
    }

    public function render(): View
    {
        return view('components.site.head');
    }
}
