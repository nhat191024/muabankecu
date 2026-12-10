<?php

namespace App\View\Components\Site;

use App\Models\Setting;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class Head extends Component
{
    public string $fullTitle;

    public function __construct(?string $title = null, public ?string $description = null)
    {
        $this->fullTitle = filled($title) ? $title.' - '.Setting::siteName() : Setting::siteName();
    }

    public function render(): View
    {
        return view('components.site.head');
    }
}
