<?php

namespace App\Filament\Resources\Pages\Pages;

use App\Enums\PublishStatus;
use App\Filament\Resources\Pages\PageResource;
use App\Models\Page;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPage extends EditRecord
{
    protected static string $resource = PageResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->modalDescription(fn (Page $record): string => $record->status === PublishStatus::Draft
                    ? 'Bạn có chắc muốn xóa trang này?'
                    : 'Trang đã từng đăng. Sau khi xóa, đường dẫn cũ sẽ tự chuyển hướng về trang chủ.'),
        ];
    }
}
