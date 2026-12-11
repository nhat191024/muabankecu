<?php

namespace App\View\Components\Site;

use App\Enums\MenuLocation;
use App\Models\Category;
use App\Models\MenuItem;
use App\Models\Setting;
use App\Services\SiteImages;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\View\Component;

class Header extends Component
{
    public string $siteName;

    public ?string $logoUrl = null;

    /** @var array{width: int, height: int}|array{} */
    public array $logoSize = [];

    public ?string $hotline;

    public ?string $address;

    public ?string $email;

    public ?string $telUrl;

    public ?string $zaloUrl;

    /** @var Collection<int, MenuItem> */
    public Collection $menu;

    /** @var Collection<int, Category> */
    public Collection $categories;

    public function __construct()
    {
        $this->siteName = Setting::siteName();
        $this->findLogo();
        $this->hotline = Setting::valueOf('hotline');
        $this->address = Setting::valueOf('address');
        $this->email = Setting::valueOf('email');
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
     * Take the logo file dropped into public/images, with its size so the header
     * keeps its shape while the picture loads. An SVG states no size here.
     */
    private function findLogo(): void
    {
        $path = SiteImages::logoPath();

        if ($path === null) {
            return;
        }

        $this->logoUrl = asset($path);
        // Quiet on purpose: a damaged file must not take every page down with it.
        $size = @getimagesize(public_path($path));

        if ($size !== false) {
            $this->logoSize = ['width' => $size[0], 'height' => $size[1]];
        }
    }
}
