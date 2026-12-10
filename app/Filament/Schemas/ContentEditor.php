<?php

namespace App\Filament\Schemas;

use App\Models\Product;
use Filament\Forms\Components\RichEditor;

class ContentEditor
{
    public static function make(string $name): RichEditor
    {
        return RichEditor::make($name)
            ->toolbarButtons([
                ['bold', 'italic', 'underline', 'link'],
                ['h2', 'h3'],
                ['bulletList', 'orderedList', 'blockquote'],
                ['table', 'attachFiles'],
                ['undo', 'redo'],
            ])
            // Any other type is refused by the media collection, which would be a server error.
            ->fileAttachmentsAcceptedFileTypes(Product::IMAGE_MIME_TYPES)
            ->fileAttachmentsMaxSize(ImageUpload::MAX_KILOBYTES);
    }
}
