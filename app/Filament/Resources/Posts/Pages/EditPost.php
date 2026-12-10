<?php

namespace App\Filament\Resources\Posts\Pages;

use App\Filament\Resources\Posts\PostResource;
use App\Models\Post;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPost extends EditRecord
{
    protected static string $resource = PostResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->modalDescription(fn (Post $record): string => $record->published_at === null
                    ? 'Bạn có chắc muốn xóa bài viết này?'
                    : 'Bài viết đã từng đăng. Sau khi xóa, đường dẫn cũ sẽ tự chuyển hướng về /tin-tuc.'),
        ];
    }
}
