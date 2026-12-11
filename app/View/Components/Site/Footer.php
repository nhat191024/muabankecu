<?php

namespace App\View\Components\Site;

use App\Enums\MenuLocation;
use App\Models\Category;
use App\Models\MenuItem;
use App\Models\Setting;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\View\Component;

class Footer extends Component
{
    public string $siteName;

    public ?string $address;

    public ?string $hotline;

    public ?string $telUrl;

    public ?string $email;

    public ?string $zaloUrl;

    /** @var Collection<int, MenuItem> */
    public Collection $menu;

    /** @var Collection<int, Category> */
    public Collection $categories;

    public function __construct()
    {
        $this->siteName = Setting::siteName();
        $this->address = Setting::valueOf('address');
        $this->hotline = Setting::valueOf('hotline');
        $this->telUrl = Setting::telUrl();
        $this->email = Setting::valueOf('email');
        $this->zaloUrl = Setting::zaloUrl();
        $this->menu = MenuItem::tree(MenuLocation::Footer);
        $this->categories = Category::visibleProductTree();
    }

    public function render(): View
    {
        return view('components.site.footer');
    }
}
