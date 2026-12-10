<?php

namespace App\Filament\Resources\ContactMessages\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class ContactMessageInfolist
{
    /**
     * Visitors write the message and the source address, so both stay plain text.
     */
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('full_name')
                    ->label('Họ tên'),
                TextEntry::make('phone')
                    ->label('Số điện thoại')
                    ->copyable()
                    ->copyMessage('Đã sao chép'),
                TextEntry::make('product.name')
                    ->label('Sản phẩm')
                    ->placeholder('—'),
                TextEntry::make('status')
                    ->label('Trạng thái')
                    ->badge(),
                TextEntry::make('content')
                    ->label('Nội dung')
                    // Keeps the line breaks the visitor typed.
                    ->extraAttributes(['style' => 'white-space: pre-line'])
                    ->columnSpanFull(),
                TextEntry::make('source_url')
                    ->label('Gửi từ trang')
                    ->placeholder('—')
                    ->columnSpanFull(),
                TextEntry::make('created_at')
                    ->label('Ngày gửi')
                    ->dateTime('d/m/Y H:i'),
                TextEntry::make('consented_at')
                    ->label('Đồng ý chính sách lúc')
                    ->dateTime('d/m/Y H:i')
                    ->placeholder('—'),
                TextEntry::make('notified_at')
                    ->label('Báo email lúc')
                    ->dateTime('d/m/Y H:i')
                    ->placeholder('Chưa báo'),
                TextEntry::make('handled_at')
                    ->label('Xử lý lúc')
                    ->dateTime('d/m/Y H:i')
                    ->placeholder('Chưa xử lý'),
            ]);
    }
}
