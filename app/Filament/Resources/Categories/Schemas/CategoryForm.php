<?php

namespace App\Filament\Resources\Categories\Schemas;

use App\Enums\CategoryType;
use App\Filament\Schemas\SeoSection;
use App\Filament\Schemas\SlugInputs;
use App\Models\Category;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rules\Unique;

class CategoryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('type')
                    ->label('Loại')
                    ->options(CategoryType::class)
                    ->default(CategoryType::Product)
                    ->required()
                    ->selectablePlaceholder(false)
                    // Moving a category to the other type would strand its products or posts.
                    ->disabled(fn (?Category $record): bool => $record !== null)
                    ->live()
                    ->afterStateUpdated(fn (Set $set) => $set('parent_id', null)),
                Select::make('parent_id')
                    ->label('Danh mục cha')
                    ->relationship(
                        name: 'parent',
                        titleAttribute: 'name',
                        modifyQueryUsing: fn (Builder $query, Get $get, ?Category $record): Builder => $query
                            ->where('type', self::type($get))
                            ->when($record, fn (Builder $query) => $query->whereKeyNot([$record->id, ...$record->descendantIds()])),
                    )
                    ->searchable()
                    ->preload(),
                ...SlugInputs::make(
                    source: 'name',
                    label: 'Tên danh mục',
                    pathPrefix: fn (Get $get): ?string => self::type($get) === CategoryType::Product ? '/danh-muc/' : null,
                    modifyUniqueRule: fn (Unique $rule, Get $get): Unique => $rule->where('type', self::type($get)?->value),
                    sourceMaxLength: 150,
                ),
                Textarea::make('description')
                    ->label('Mô tả')
                    ->rows(4)
                    ->maxLength(5000)
                    ->columnSpanFull(),
                Toggle::make('is_visible')
                    ->label('Hiển thị')
                    ->default(true),
                TextInput::make('sort_order')
                    ->label('Thứ tự')
                    ->integer()
                    // Larger numbers do not fit the column on MySQL.
                    ->minValue(0)
                    ->maxValue(1_000_000)
                    ->required()
                    ->default(0),
                SeoSection::make('name')
                    ->columnSpanFull(),
            ]);
    }

    private static function type(Get $get): ?CategoryType
    {
        $state = $get('type');

        return $state instanceof CategoryType ? $state : CategoryType::tryFrom((string) $state);
    }
}
