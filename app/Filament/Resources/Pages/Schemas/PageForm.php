<?php

namespace App\Filament\Resources\Pages\Schemas;

use App\Enums\PageType;
use App\Filament\Schemas\ContentEditor;
use App\Filament\Schemas\ImageUpload;
use App\Filament\Schemas\PublishStatusSelect;
use App\Filament\Schemas\SeoSection;
use App\Filament\Schemas\SlugInputs;
use App\Models\Page;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class PageForm
{
    public static function configure(Schema $schema): Schema
    {
        [$title, $slug] = SlugInputs::make(
            source: 'title',
            label: 'Tiêu đề',
            pathPrefix: fn (?Page $record): ?string => self::isSystem($record) ? null : '/',
            reserved: Page::RESERVED_SLUGS,
        );

        return $schema
            ->components([
                Select::make('type')
                    ->label('Loại trang')
                    // System pages are seeded; the form can neither create one nor change one.
                    ->options(fn (?Page $record): array => self::typeOptions($record))
                    ->default(PageType::Static->value)
                    ->required()
                    ->selectablePlaceholder(false)
                    ->disabled(fn (?Page $record): bool => self::isSystem($record))
                    ->live(),
                TextInput::make('area_name')
                    ->label('Địa bàn')
                    ->required()
                    ->maxLength(100)
                    ->visible(fn (Get $get): bool => self::isArea($get)),
                $title->columnSpanFull(),
                $slug->disabled(fn (?Page $record): bool => self::isSystem($record)),
                PublishStatusSelect::make()
                    ->disabled(fn (?Page $record): bool => self::isSystem($record)),
                ImageUpload::make('cover', 'cover')
                    ->label('Ảnh đại diện')
                    ->columnSpanFull(),
                ContentEditor::make('content')
                    ->label('Nội dung')
                    ->helperText(fn (Get $get): ?string => self::isArea($get)
                        ? 'Mỗi địa bàn cần nội dung riêng, không sao chép từ trang khác.'
                        : null)
                    ->columnSpanFull(),
                SeoSection::make('title')
                    ->columnSpanFull(),
            ]);
    }

    /**
     * @return array<string, string>
     */
    private static function typeOptions(?Page $record): array
    {
        $types = self::isSystem($record) ? [PageType::System] : [PageType::Static, PageType::Area];

        $options = [];

        foreach ($types as $type) {
            $options[$type->value] = $type->getLabel();
        }

        return $options;
    }

    private static function isSystem(?Page $record): bool
    {
        return $record?->type === PageType::System;
    }

    private static function isArea(Get $get): bool
    {
        $type = $get('type');

        return ($type instanceof PageType ? $type : PageType::tryFrom((string) $type)) === PageType::Area;
    }
}
