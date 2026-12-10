<?php

namespace App\View\Components\Site;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class MenuLink extends Component
{
    public bool $current;

    public bool $external;

    public function __construct(public string $url)
    {
        // url() completes a path on this site and leaves a full address alone.
        $target = rtrim(url($url), '/');

        $this->current = $target === request()->url();
        $this->external = parse_url($target, PHP_URL_HOST) !== request()->getHost();
    }

    public function render(): View
    {
        return view('components.site.menu-link');
    }
}
