<?php

namespace App\Filament\Resources\Products\Tables;

use App\Enums\CategoryType;
use App\Enums\PublishStatus;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\SpatieMediaLibraryImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ProductsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['category', 'media']))
            ->defaultSort('created_at', 'desc')
            ->columns([
                SpatieMediaLibraryImageColumn::make('images')
                    ->label('Ảnh')
                    ->collection('images')
                    ->conversion('thumb')
                    ->visibility('public')
                    ->limit(1),
                TextColumn::make('code')
                    ->label('Mã')
                    ->searchable(),
                TextColumn::make('name')
                    ->label('Tên sản phẩm')
                    ->searchable()
                    ->wrap(),
                TextColumn::make('category.name')
                    ->label('Danh mục'),
                TextColumn::make('status')
                    ->label('Trạng thái')
                    ->badge(),
                TextColumn::make('published_at')
                    ->label('Ngày đăng')
                    ->dateTime('d/m/Y H:i')
                    ->placeholder('Chưa đăng')
                    ->sortable(),
                TextColumn::make('updated_at')
                    ->label('Ngày sửa')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('category_id')
                    ->label('Danh mục')
                    ->relationship('category', 'name', fn (Builder $query): Builder => $query->where('type', CategoryType::Product))
                    ->searchable()
                    ->preload(),
                SelectFilter::make('status')
                    ->label('Trạng thái')
                    ->options(PublishStatus::class),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }
}
