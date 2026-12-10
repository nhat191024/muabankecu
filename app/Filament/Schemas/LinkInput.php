<?php

namespace App\Filament\Schemas;

use App\Enums\CategoryType;
use App\Enums\PublishStatus;
use App\Models\Category;
use App\Models\Page;
use Filament\Forms\Components\TextInput;

class LinkInput
{
    /**
     * A link to a path on this site or to a web address. Other schemes, such as
     * javascript:, would run script in the visitor's browser.
     */
    public static function make(string $name): TextInput
    {
        return TextInput::make($name)
            ->maxLength(255)
            ->regex('~^(?:/(?![/\\\\])[^\s\p{C}]*|https?://[^\s\p{C}/\\\\][^\s\p{C}]*)$~Diu')
            ->validationMessages(['regex' => 'Liên kết phải bắt đầu bằng / hoặc http://, https:// và không có khoảng trắng.'])
            ->datalist(fn (): array => self::suggestions());
    }

    /**
     * Paths worth linking to. Anything else can still be typed.
     *
     * @return list<string>
     */
    private static function suggestions(): array
    {
        $paths = ['/', '/san-pham', '/tin-tuc', '/lien-he'];

        // System pages have no path of their own; the fixed ones above stand for them.
        foreach (Page::query()->where('status', PublishStatus::Published)->orderBy('title')->get() as $page) {
            $paths[] = $page->publicPath();
        }

        foreach (Category::query()->where('type', CategoryType::Product)->where('is_visible', true)->orderBy('sort_order')->get() as $category) {
            $paths[] = $category->publicPath();
        }

        return array_values(array_filter($paths));
    }
}
