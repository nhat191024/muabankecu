<?php

namespace App\Filament\Resources\MenuItems\Pages;

use App\Enums\MenuLocation;
use App\Filament\Resources\MenuItems\MenuItemResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListMenuItems extends ListRecords
{
    protected static string $resource = MenuItemResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }

    /**
     * One tab per location, so dragging only orders items of the same menu.
     *
     * @return array<string, Tab>
     */
    public function getTabs(): array
    {
        $tabs = [];

        foreach (MenuLocation::cases() as $location) {
            $tabs[$location->value] = Tab::make($location->getLabel())
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('location', $location));
        }

        return $tabs;
    }
}
