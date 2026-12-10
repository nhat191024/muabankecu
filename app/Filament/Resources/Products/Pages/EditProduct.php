<?php

namespace App\Filament\Resources\Products\Pages;

use App\Enums\PublishStatus;
use App\Filament\Resources\Products\ProductResource;
use App\Models\Product;
use App\Models\Redirect;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\Select;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;

class EditProduct extends EditRecord
{
    private const string PRODUCT_LIST_PATH = '/san-pham';

    protected static string $resource = ProductResource::class;

    protected function getHeaderActions(): array
    {
        return [
            $this->hideAction(),
            DeleteAction::make(),
        ];
    }

    /**
     * Take a published product offline and say where its visitors go instead.
     */
    private function hideAction(): Action
    {
        return Action::make('hide')
            ->label('Ẩn sản phẩm')
            ->icon(Heroicon::OutlinedEyeSlash)
            ->color('warning')
            ->authorize('update')
            ->visible(fn (Product $record): bool => $record->status === PublishStatus::Published)
            ->modalHeading('Ẩn sản phẩm')
            ->modalSubmitActionLabel('Ẩn sản phẩm')
            ->schema([
                Select::make('redirect_to')
                    ->label('Chuyển khách đến')
                    ->options(fn (Product $record): array => $this->redirectTargets($record))
                    ->default(fn (Product $record): string => $record->category->is_visible
                        ? (string) $record->category->publicPath()
                        : self::PRODUCT_LIST_PATH)
                    ->searchable()
                    ->helperText('Để trống thì khách mở đường dẫn cũ sẽ không được chuyển đi đâu.'),
            ])
            ->action(function (array $data, Product $record): void {
                $record->update(['status' => PublishStatus::Hidden]);

                if (filled($data['redirect_to'])) {
                    Redirect::record((string) $record->publicPath(), $data['redirect_to']);
                }

                // The form still holds the old status and would publish it again on save.
                $this->refreshFormData(['status']);
            })
            ->successNotificationTitle('Đã ẩn sản phẩm');
    }

    /**
     * Pages a hidden product can hand its visitors to, keyed by path.
     *
     * @return array<string, string>
     */
    private function redirectTargets(Product $product): array
    {
        $targets = [];

        if ($product->category->is_visible) {
            $targets[(string) $product->category->publicPath()] = "Danh mục: {$product->category->name}";
        }

        $targets[self::PRODUCT_LIST_PATH] = 'Trang danh sách sản phẩm';

        Product::query()
            ->where('status', PublishStatus::Published)
            ->whereKeyNot($product->getKey())
            ->orderBy('name')
            ->get(['id', 'code', 'name', 'slug'])
            ->each(function (Product $other) use (&$targets): void {
                $targets[(string) $other->publicPath()] = "{$other->code} - {$other->name}";
            });

        return $targets;
    }
}
