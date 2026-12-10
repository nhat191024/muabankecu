<?php

namespace App\Filament\Resources\MenuItems\Schemas;

use App\Enums\MenuLocation;
use App\Filament\Schemas\LinkInput;
use App\Models\MenuItem;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

class MenuItemForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('location')
                    ->label('Vị trí')
                    ->options(MenuLocation::class)
                    ->default(MenuLocation::Main)
                    ->required()
                    ->selectablePlaceholder(false)
                    // Children are tied to their parent's location, so an item does not move.
                    ->disabled(fn (?MenuItem $record): bool => $record !== null)
                    ->live()
                    ->afterStateUpdated(fn (Set $set) => $set('parent_id', null)),
                Select::make('parent_id')
                    ->label('Mục cha')
                    ->relationship(
                        name: 'parent',
                        titleAttribute: 'label',
                        modifyQueryUsing: fn (Builder $query, Get $get, ?MenuItem $record): Builder => $query
                            ->where('location', self::location($get))
                            // The menu has one level of children only.
                            ->whereNull('parent_id')
                            ->when($record, fn (Builder $query) => $query->whereKeyNot($record->getKey())),
                    )
                    ->searchable()
                    ->preload()
                    ->disabled(fn (?MenuItem $record): bool => self::hasChildren($record))
                    ->helperText(fn (?MenuItem $record): ?string => self::hasChildren($record)
                        ? 'Mục đang có mục con nên không đặt được mục cha.'
                        : null),
                TextInput::make('label')
                    ->label('Nhãn')
                    ->required()
                    ->maxLength(100),
                LinkInput::make('url')
                    ->label('Liên kết')
                    ->required(),
                Toggle::make('is_visible')
                    ->label('Hiển thị')
                    ->default(true),
            ]);
    }

    private static function location(Get $get): ?MenuLocation
    {
        $state = $get('location');

        return $state instanceof MenuLocation ? $state : MenuLocation::tryFrom((string) $state);
    }

    private static function hasChildren(?MenuItem $record): bool
    {
        return $record !== null && $record->children()->exists();
    }
}
