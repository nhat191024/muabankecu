<?php

namespace App\Filament\Resources\Redirects\Schemas;

use App\Models\Redirect;
use Closure;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class RedirectForm
{
    /**
     * A path on this site: one leading slash, no backslash after it and no spaces.
     */
    private const string SITE_PATH = '~^/(?![/\\\\])[^\s\p{C}]*$~Du';

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                self::pathInput('from_path')
                    ->label('Từ đường dẫn')
                    ->maxLength(190)
                    ->unique(ignoreRecord: true)
                    ->rule(fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
                        if ($value === '/' || Str::startsWith(Str::lower((string) $value), '/admin')) {
                            $fail('Không được chuyển hướng trang chủ hoặc trang quản trị.');
                        }
                    }),
                self::pathInput('to_path')
                    ->label('Đến đường dẫn')
                    ->maxLength(255)
                    ->rule(fn (Get $get, ?Redirect $record): Closure => self::finalTarget((string) $get('from_path'), $record)),
                Select::make('status_code')
                    ->label('Loại chuyển hướng')
                    ->options([301 => '301 - Chuyển vĩnh viễn', 302 => '302 - Tạm thời'])
                    ->default(301)
                    ->required()
                    ->selectablePlaceholder(false),
            ]);
    }

    private static function pathInput(string $name): TextInput
    {
        return TextInput::make($name)
            ->required()
            ->regex(self::SITE_PATH)
            ->validationMessages([
                'regex' => 'Nhập đường dẫn trong website, bắt đầu bằng một dấu / và không có khoảng trắng.',
                'unique' => 'Đường dẫn này đã có chuyển hướng.',
            ])
            ->live(onBlur: true)
            ->afterStateUpdated(fn (Set $set, ?string $state) => $set($name, self::withoutTrailingSlash((string) $state)));
    }

    private static function withoutTrailingSlash(string $path): string
    {
        $trimmed = rtrim($path, '/');

        // The home page is just a slash; leave it, and "//", for the rules to judge.
        return $trimmed === '' ? $path : $trimmed;
    }

    /**
     * The target must not lead on to somewhere else, or back to where it started.
     */
    private static function finalTarget(string $from, ?Redirect $record): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($from, $record): void {
            if ($value === $from) {
                $fail('Đường dẫn đến phải khác đường dẫn đi.');

                return;
            }

            $next = Redirect::query()
                ->where('from_path', $value)
                ->when($record, fn ($query) => $query->whereKeyNot($record->getKey()))
                ->first();

            if ($next !== null) {
                $fail("Đường dẫn này đang chuyển tiếp đến {$next->to_path}. Hãy nhập thẳng đích cuối.");
            }
        };
    }
}
