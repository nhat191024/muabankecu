<?php

namespace App\Filament\Schemas;

use App\Enums\PageType;
use App\Models\Page;
use Closure;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class SlugInputs
{
    /**
     * Redirects store paths of at most 190 characters, prefix included.
     */
    private const int MAX_LENGTH = 180;

    /**
     * A name field and the slug that follows it while a record is being created.
     *
     * @param  string  $source  name of the field the slug is made from
     * @param  string|Closure|null  $pathPrefix  start of the public path, null for records without a page
     * @param  list<string>  $reserved  slugs the record may not take (system pages are exempt)
     * @param  Closure|null  $modifyUniqueRule  narrows the uniqueness check, e.g. to one category type
     * @param  int  $sourceMaxLength  size of the source column
     * @return array{TextInput, TextInput}
     */
    public static function make(string $source, string $label, string|Closure|null $pathPrefix, array $reserved = [], ?Closure $modifyUniqueRule = null, int $sourceMaxLength = 200): array
    {
        return [
            TextInput::make($source)
                ->label($label)
                ->required()
                ->maxLength($sourceMaxLength)
                ->live(onBlur: true)
                ->afterStateUpdated(function (Get $get, Set $set, ?Model $record, ?string $state, ?string $old): void {
                    // The address of an existing record only changes when someone edits it.
                    if ($record?->exists) {
                        return;
                    }

                    // A slug typed by hand no longer matches the previous name.
                    if (filled($get('slug')) && $get('slug') !== self::toSlug($old)) {
                        return;
                    }

                    $set('slug', self::toSlug($state));
                }),
            TextInput::make('slug')
                ->label('Đường dẫn')
                ->prefix($pathPrefix)
                ->required()
                ->maxLength(self::MAX_LENGTH)
                ->regex('/^[a-z0-9-]+$/')
                ->notIn(fn (?Model $record): array => $record instanceof Page && $record->type === PageType::System ? [] : $reserved)
                ->unique(ignoreRecord: true, modifyRuleUsing: $modifyUniqueRule)
                ->validationMessages([
                    'regex' => 'Đường dẫn chỉ gồm chữ không dấu, số và dấu gạch ngang.',
                    'not_in' => 'Đường dẫn này đã được hệ thống sử dụng.',
                    'unique' => 'Đường dẫn này đã có nội dung khác dùng.',
                ])
                ->helperText(fn (?Model $record): ?string => $record?->exists
                    ? 'Đổi đường dẫn của nội dung đã đăng sẽ tự tạo chuyển hướng 301.'
                    : null)
                ->live(onBlur: true)
                ->afterStateUpdated(fn (Set $set, ?string $state) => $set('slug', self::toSlug($state))),
        ];
    }

    private static function toSlug(?string $value): string
    {
        return rtrim(substr(Str::slug((string) $value), 0, self::MAX_LENGTH), '-');
    }
}
