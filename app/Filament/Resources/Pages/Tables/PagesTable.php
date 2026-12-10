<?php

namespace App\Filament\Resources\Pages\Tables;

use App\Enums\PageType;
use App\Enums\PublishStatus;
use App\Models\Page;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class PagesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('title')
                    ->label('Tiêu đề')
                    ->searchable()
                    ->wrap(),
                TextColumn::make('type')
                    ->label('Loại')
                    ->badge(),
                TextColumn::make('path')
                    ->label('Đường dẫn')
                    ->state(fn (Page $record): ?string => $record->publicPath())
                    ->placeholder('—'),
                TextColumn::make('status')
                    ->label('Trạng thái')
                    ->badge(),
                TextColumn::make('updated_at')
                    ->label('Ngày sửa')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('type')
                    ->label('Loại')
                    ->options(PageType::class),
                SelectFilter::make('status')
                    ->label('Trạng thái')
                    ->options(PublishStatus::class),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }
}
