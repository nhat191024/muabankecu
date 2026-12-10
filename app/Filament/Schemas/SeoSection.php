<?php

namespace App\Filament\Schemas;

use Closure;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;

class SeoSection
{
    /**
     * @param  string  $source  name of the field shown as the default title
     */
    public static function make(string $source): Section
    {
        return Section::make('SEO')
            ->collapsible()
            ->schema([
                TextInput::make('meta_title')
                    ->label('Tiêu đề SEO')
                    ->maxLength(255)
                    ->placeholder(fn (Get $get): ?string => $get($source))
                    ->live(debounce: 500)
                    ->hint(self::characterCount(60)),
                Textarea::make('meta_description')
                    ->label('Mô tả SEO')
                    ->maxLength(320)
                    ->rows(3)
                    ->helperText('Để trống thì tự lấy từ nội dung.')
                    ->live(debounce: 500)
                    ->hint(self::characterCount(160)),
                ImageUpload::make('og', 'og')
                    ->label('Ảnh chia sẻ'),
            ]);
    }

    /**
     * The recommended length is advice only; longer text is still accepted.
     */
    private static function characterCount(int $recommended): Closure
    {
        return fn (?string $state): string => mb_strlen((string) $state)." ký tự, nên tối đa {$recommended}";
    }
}
