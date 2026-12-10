<?php

namespace App\Filament\Schemas;

use App\Enums\PublishStatus;
use Filament\Forms\Components\Select;

class PublishStatusSelect
{
    public static function make(): Select
    {
        return Select::make('status')
            ->label('Trạng thái')
            ->options(PublishStatus::class)
            ->default(PublishStatus::Draft)
            ->required()
            ->selectablePlaceholder(false);
    }
}
