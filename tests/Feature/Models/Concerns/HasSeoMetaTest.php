<?php

use App\Models\Category;
use App\Models\Page;
use App\Models\Post;
use App\Models\Product;

it('prefers the meta values typed by hand', function () {
    $product = Product::factory()->make(['meta_title' => 'Tiêu đề riêng', 'meta_description' => 'Mô tả riêng']);

    expect($product->seoTitle())->toBe('Tiêu đề riêng')
        ->and($product->seoDescription())->toBe('Mô tả riêng');
});

it('falls back to the name or title', function (string $model, string $attribute) {
    $record = $model::factory()->make([$attribute => 'Kệ sắt cũ', 'meta_title' => null]);

    expect($record->seoTitle())->toBe('Kệ sắt cũ');
})->with([
    [Product::class, 'name'],
    [Category::class, 'name'],
    [Post::class, 'title'],
    [Page::class, 'title'],
]);

it('takes the description from the first source with text', function (string $model, array $attributes, string $expected) {
    expect($model::factory()->make($attributes)->seoDescription())->toBe($expected);
})->with([
    'product summary' => [Product::class, ['short_description' => 'Tóm tắt', 'description' => '<p>Chi tiết</p>'], 'Tóm tắt'],
    'product body' => [Product::class, ['short_description' => null, 'description' => '<p>Chi tiết</p>'], 'Chi tiết'],
    'post excerpt' => [Post::class, ['excerpt' => 'Trích', 'content' => '<p>Bài</p>'], 'Trích'],
    'post body' => [Post::class, ['excerpt' => '', 'content' => '<p>Bài</p>'], 'Bài'],
    'page body' => [Page::class, ['content' => '<p>Trang</p>'], 'Trang'],
    'category' => [Category::class, ['description' => 'Loại'], 'Loại'],
]);

it('turns markup into plain text', function () {
    $page = Page::factory()->make([
        'content' => "<h2>Kệ <strong>sắt</strong></h2><p>Giá&nbsp;rẻ &amp; bền</p>\n<ul><li>Mới</li><li>Cũ</li></ul>",
    ]);

    expect($page->seoDescription())->toBe('Kệ sắt Giá rẻ & bền Mới Cũ');
});

it('cuts a long description between words within 160 characters', function () {
    $page = Page::factory()->make(['content' => '<p>'.str_repeat('đồng ', 60).'</p>']);

    expect($page->seoDescription())->toBe(trim(str_repeat('đồng ', 32)));
});

it('has no description when every source is empty', function () {
    $page = Page::factory()->make(['content' => '<p></p>']);

    expect($page->seoDescription())->toBeNull();
});
