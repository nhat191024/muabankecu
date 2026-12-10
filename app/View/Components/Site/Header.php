<?php

namespace App\View\Components\Site;

use App\Enums\MenuLocation;
use App\Models\Category;
use App\Models\MenuItem;
use App\Models\Setting;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\View\Component;

class Header extends Component
{
    public string $siteName;

    public ?string $logoUrl;

    public ?string $hotline;

    public ?string $telUrl;

    public ?string $zaloUrl;

    /** @var Collection<int, MenuItem> */
    public Collection $menu;

    /** @var Collection<int, Category> */
    public Collection $categories;

    public function __construct()
    {
        $this->siteName = Setting::siteName();
        $this->logoUrl = $this->findLogo();
        $this->hotline = Setting::valueOf('hotline');
        $this->telUrl = Setting::telUrl();
        $this->zaloUrl = Setting::zaloUrl();
        $this->menu = MenuItem::tree(MenuLocation::Main);
        $this->categories = Category::visibleProductTree();
    }

    public function render(): View
    {
        return view('components.site.header');
    }

    /**
     * The logo file dropped into public/images, if there is one.
     */
    private function findLogo(): ?string
    {
        foreach (['images/logo.svg', 'images/logo.png'] as $path) {
            if (is_file(public_path($path))) {
                return asset($path);
            }
        }

        return null;
    }
}
