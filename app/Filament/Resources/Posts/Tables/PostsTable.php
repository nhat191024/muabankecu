<?php

namespace App\Filament\Resources\Posts\Tables;

use App\Enums\CategoryType;
use App\Enums\PublishStatus;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\SpatieMediaLibraryImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class PostsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['category', 'author', 'media']))
            ->defaultSort('created_at', 'desc')
            ->columns([
                SpatieMediaLibraryImageColumn::make('cover')
                    ->label('Ảnh')
                    ->collection('cover')
                    ->conversion('thumb')
                    ->visibility('public'),
                TextColumn::make('title')
                    ->label('Tiêu đề')
                    ->searchable()
                    ->wrap(),
                TextColumn::make('category.name')
                    ->label('Danh mục')
                    ->placeholder('—'),
                TextColumn::make('author.name')
                    ->label('Tác giả')
                    ->placeholder('—'),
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
                    ->relationship('category', 'name', fn (Builder $query): Builder => $query->where('type', CategoryType::Post))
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
