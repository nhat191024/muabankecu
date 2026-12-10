<?php

namespace App\Filament\Resources\Products\Schemas;

use App\Enums\CategoryType;
use App\Filament\Schemas\ContentEditor;
use App\Filament\Schemas\ImageUpload;
use App\Filament\Schemas\PublishStatusSelect;
use App\Filament\Schemas\SeoSection;
use App\Filament\Schemas\SlugInputs;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

class ProductForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('category_id')
                    ->label('Danh mục')
                    ->relationship(
                        name: 'category',
                        titleAttribute: 'name',
                        modifyQueryUsing: fn (Builder $query): Builder => $query->where('type', CategoryType::Product),
                    )
                    ->required()
                    ->searchable()
                    ->preload(),
                TextInput::make('code')
                    ->label('Mã sản phẩm')
                    ->required()
                    ->maxLength(50)
                    ->unique(ignoreRecord: true),
                ...SlugInputs::make('name', 'Tên sản phẩm', '/san-pham/'),
                Textarea::make('short_description')
                    ->label('Mô tả ngắn')
                    ->rows(3)
                    ->maxLength(500)
                    ->columnSpanFull(),
                ContentEditor::make('description')
                    ->label('Mô tả chi tiết')
                    ->columnSpanFull(),
                ImageUpload::make('images', 'images')
                    ->label('Hình ảnh')
                    ->multiple()
                    ->reorderable()
                    ->appendFiles()
                    ->maxFiles(20)
                    ->panelLayout('grid')
                    ->helperText('Ảnh đầu tiên là ảnh đại diện. Kéo thả để đổi thứ tự.')
                    ->columnSpanFull(),
                PublishStatusSelect::make(),
                SeoSection::make('name')
                    ->columnSpanFull(),
            ]);
    }
}
