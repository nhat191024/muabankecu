<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum MenuLocation: string implements HasLabel
{
    case Main = 'main';
    case Footer = 'footer';

    public function getLabel(): string
    {
        return match ($this) {
            self::Main => 'Menu chính',
            self::Footer => 'Chân trang',
        };
    }
}
