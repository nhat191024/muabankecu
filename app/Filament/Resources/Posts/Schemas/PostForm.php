<?php

namespace App\Filament\Resources\Posts\Schemas;

use App\Enums\CategoryType;
use App\Enums\PublishStatus;
use App\Filament\Schemas\ContentEditor;
use App\Filament\Schemas\ImageUpload;
use App\Filament\Schemas\PublishStatusSelect;
use App\Filament\Schemas\SeoSection;
use App\Filament\Schemas\SlugInputs;
use App\Models\Post;
use App\Models\Product;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

class PostForm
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
                        modifyQueryUsing: fn (Builder $query): Builder => $query->where('type', CategoryType::Post),
                    )
                    ->searchable()
                    ->preload()
                    ->columnSpanFull(),
                ...SlugInputs::make('title', 'Tiêu đề', '/tin-tuc/'),
                Textarea::make('excerpt')
                    ->label('Mô tả ngắn')
                    ->rows(3)
                    ->maxLength(500)
                    ->columnSpanFull(),
                ImageUpload::make('cover', 'cover')
                    ->label('Ảnh đại diện')
                    ->columnSpanFull(),
                ContentEditor::make('content')
                    ->label('Nội dung')
                    ->columnSpanFull(),
                self::relatedProducts()
                    ->columnSpanFull(),
                PublishStatusSelect::make(),
                SeoSection::make('title')
                    ->columnSpanFull(),
            ]);
    }

    /**
     * Filament leaves the pivot's sort_order alone, so the order is read and written here.
     */
    private static function relatedProducts(): Select
    {
        return Select::make('products')
            ->label('Sản phẩm liên quan')
            ->multiple()
            ->reorderable()
            // The relation sorts by its pivot. The list of choices must inherit neither the order
            // nor the pivot column, which would repeat a product once per post that links to it.
            ->relationship('products', 'name', fn (Builder $query): Builder => $query->reorder('products.name')->select('products.*'))
            ->searchable(['code', 'name'])
            ->preload()
            ->getOptionLabelFromRecordUsing(fn (Product $record): string => self::productLabel($record))
            ->loadStateFromRelationshipsUsing(function (Select $component, Post $record): void {
                $component->state(
                    $record->products()->pluck('products.id')->map(fn (mixed $id): string => (string) $id)->all(),
                );
            })
            ->saveRelationshipsUsing(function (Post $record, ?array $state): void {
                $pivots = [];

                foreach (array_values($state ?? []) as $position => $id) {
                    $pivots[$id] = ['sort_order' => $position];
                }

                $record->products()->sync($pivots);
            });
    }

    private static function productLabel(Product $product): string
    {
        $label = "{$product->code} - {$product->name}";

        return $product->status === PublishStatus::Published ? $label : "{$label} ({$product->status->getLabel()})";
    }
}
