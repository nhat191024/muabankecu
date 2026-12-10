<?php

namespace App\View\Components\Site;

use App\Models\Setting;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class FloatingContact extends Component
{
    public ?string $telUrl;

    public ?string $zaloUrl;

    public function __construct()
    {
        $this->telUrl = Setting::telUrl();
        $this->zaloUrl = Setting::zaloUrl();
    }

    public function shouldRender(): bool
    {
        return $this->telUrl !== null || $this->zaloUrl !== null;
    }

    public function render(): View
    {
        return view('components.site.floating-contact');
    }
}
