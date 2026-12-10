<?php

namespace App\View\Components\Site;

use App\Models\Setting;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class ContactBlock extends Component
{
    public ?string $hotline;

    public ?string $telUrl;

    public ?string $zaloUrl;

    public ?string $email;

    public ?string $address;

    public function __construct()
    {
        $this->hotline = Setting::valueOf('hotline');
        $this->telUrl = Setting::telUrl();
        $this->zaloUrl = Setting::zaloUrl();
        $this->email = Setting::valueOf('email');
        $this->address = Setting::valueOf('address');
    }

    public function shouldRender(): bool
    {
        return $this->telUrl !== null || $this->zaloUrl !== null || filled($this->email) || filled($this->address);
    }

    public function render(): View
    {
        return view('components.site.contact-block');
    }
}
