<?php

namespace App\Filament\Resources\Categories\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class CategoriesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('parent'))
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->columns([
                TextColumn::make('name')
                    ->label('Tên danh mục')
                    ->searchable(),
                TextColumn::make('parent.name')
                    ->label('Danh mục cha')
                    ->placeholder('—'),
                TextColumn::make('type')
                    ->label('Loại')
                    ->badge(),
                TextColumn::make('products_count')
                    ->label('Số sản phẩm')
                    ->counts('products'),
                TextColumn::make('posts_count')
                    ->label('Số bài viết')
                    ->counts('posts'),
                IconColumn::make('is_visible')
                    ->label('Hiển thị')
                    ->boolean(),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }
}
