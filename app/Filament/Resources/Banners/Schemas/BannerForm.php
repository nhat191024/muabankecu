<?php

namespace App\Filament\Resources\Banners\Schemas;

use App\Filament\Schemas\ImageUpload;
use App\Filament\Schemas\LinkInput;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class BannerForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                ImageUpload::make('image', 'image')
                    ->label('Ảnh')
                    ->required()
                    ->helperText('Nên dùng ảnh ngang, khoảng 1600×700.')
                    ->columnSpanFull(),
                TextInput::make('title')
                    ->label('Dòng giới thiệu')
                    ->maxLength(200),
                LinkInput::make('link_url')
                    ->label('Liên kết'),
                Toggle::make('is_visible')
                    ->label('Hiển thị')
                    ->default(true),
            ]);
    }
}
