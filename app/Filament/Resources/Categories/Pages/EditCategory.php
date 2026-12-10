<?php

namespace App\Filament\Resources\Categories\Pages;

use App\Exceptions\CategoryInUseException;
use App\Filament\Resources\Categories\CategoryResource;
use App\Models\Category;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditCategory extends EditRecord
{
    protected static string $resource = CategoryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->before(function (DeleteAction $action, Category $record): void {
                    if (! $record->isInUse()) {
                        return;
                    }

                    Notification::make()
                        ->danger()
                        ->title('Không thể xóa danh mục')
                        ->body((new CategoryInUseException($record))->getMessage())
                        ->send();

                    $action->halt();
                }),
        ];
    }
}
