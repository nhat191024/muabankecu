<?php

namespace App\Filament\Resources\ContactMessages\Actions;

use App\Enums\ContactMessageStatus;
use App\Models\ContactMessage;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;

class ChangeStatusActions
{
    /**
     * One action per status, each offered for messages that do not have it yet.
     *
     * @return list<Action>
     */
    public static function make(): array
    {
        return [
            self::to(ContactMessageStatus::Handled, 'markHandled', 'Đã xử lý', Heroicon::OutlinedCheckCircle),
            self::to(ContactMessageStatus::Spam, 'markSpam', 'Đánh dấu spam', Heroicon::OutlinedNoSymbol),
            self::to(ContactMessageStatus::New, 'markNew', 'Chuyển về mới', Heroicon::OutlinedArrowUturnLeft),
        ];
    }

    private static function to(ContactMessageStatus $status, string $name, string $label, Heroicon $icon): Action
    {
        return Action::make($name)
            ->label($label)
            ->icon($icon)
            ->color($status->getColor())
            ->authorize('update')
            ->visible(fn (ContactMessage $record): bool => $record->status !== $status)
            ->action(fn (ContactMessage $record) => $record->update(['status' => $status]))
            ->successNotificationTitle('Đã đổi trạng thái');
    }
}
