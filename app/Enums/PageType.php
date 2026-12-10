<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum PageType: string implements HasLabel
{
    case System = 'system';
    case Static = 'static';
    case Area = 'area';

    public function getLabel(): string
    {
        return match ($this) {
            self::System => 'Trang hệ thống',
            self::Static => 'Trang tĩnh',
            self::Area => 'Trang khu vực',
        };
    }
}
