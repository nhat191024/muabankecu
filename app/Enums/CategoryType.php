<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum CategoryType: string implements HasLabel
{
    case Product = 'product';
    case Post = 'post';

    public function getLabel(): string
    {
        return match ($this) {
            self::Product => 'Sản phẩm',
            self::Post => 'Bài viết',
        };
    }
}
