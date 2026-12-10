<?php

use App\Enums\PageType;
use App\Enums\PublishStatus;
use App\Models\Category;
use App\Models\Page;
use App\Models\Post;
use App\Models\Product;
use App\Models\Redirect;

/**
 * @return array<string, string> old path to new path
 */
function redirects(): array
{
    return Redirect::query()->pluck('to_path', 'from_path')->all();
}

it('redirects the old address of published content whose slug changes', function (string $model, string $prefix) {
    $record = $model::factory()->published()->create(['slug' => 'cu']);

    $record->update(['slug' => 'moi']);

    expect(redirects())->toBe([$prefix.'cu' => $prefix.'moi'])
        ->and(Redirect::sole()->status_code)->toBe(301);
})->with([
    'product' => [Product::class, '/san-pham/'],
    'post' => [Post::class, '/tin-tuc/'],
    'page' => [Page::class, '/'],
]);

it('redirects a product category whose slug changes', function () {
    $category = Category::factory()->create(['slug' => 'cu']);

    $category->update(['slug' => 'moi']);

    expect(redirects())->toBe(['/danh-muc/cu' => '/danh-muc/moi']);
});

it('does not redirect a draft whose slug changes', function (string $model) {
    $record = $model::factory()->create(['slug' => 'cu']);

    $record->update(['slug' => 'moi']);

    $this->assertDatabaseEmpty('redirects');
})->with([Product::class, Post::class, Page::class]);

it('does not redirect content that is published by the same save that renames it', function (string $model) {
    $record = $model::factory()->create(['slug' => 'cu']);

    $record->update(['slug' => 'moi', 'status' => PublishStatus::Published]);

    $this->assertDatabaseEmpty('redirects');
})->with([Product::class, Post::class, Page::class]);

it('still redirects content that was published and then hidden', function (string $model) {
    $record = $model::factory()->published()->create(['slug' => 'cu']);
    $record->update(['status' => PublishStatus::Hidden]);

    $record->update(['slug' => 'moi']);

    expect(Redirect::count())->toBe(1);
})->with([Product::class, Post::class, Page::class]);

it('points every earlier address straight at the latest one', function () {
    $product = Product::factory()->published()->create(['slug' => 'a']);

    $product->update(['slug' => 'b']);
    $product->update(['slug' => 'c']);

    expect(redirects())->toEqualCanonicalizing([
        '/san-pham/a' => '/san-pham/c',
        '/san-pham/b' => '/san-pham/c',
    ]);
});

it('does not redirect an address to itself when a slug is changed back', function () {
    $product = Product::factory()->published()->create(['slug' => 'a']);

    $product->update(['slug' => 'b']);
    $product->update(['slug' => 'a']);

    expect(redirects())->toBe(['/san-pham/b' => '/san-pham/a']);
});

it('sends a deleted public record to its listing', function (Closure $create, string $from, string $to) {
    $create()->delete();

    expect(redirects())->toBe([$from => $to]);
})->with([
    'product' => [fn () => Product::factory()->published()->create(['slug' => 'ke']), '/san-pham/ke', '/san-pham'],
    'post' => [fn () => Post::factory()->published()->create(['slug' => 'bai']), '/tin-tuc/bai', '/tin-tuc'],
    'page' => [fn () => Page::factory()->published()->create(['slug' => 'trang']), '/trang', '/'],
    'category' => [fn () => Category::factory()->create(['slug' => 'loai']), '/danh-muc/loai', '/san-pham'],
]);

it('redirects from the saved address when an unsaved slug is pending on delete', function () {
    $product = Product::factory()->published()->create(['slug' => 'da-luu']);
    $product->slug = 'chua-luu';

    $product->delete();

    expect(redirects())->toBe(['/san-pham/da-luu' => '/san-pham']);
});

it('does not redirect a deleted draft', function (string $model) {
    $model::factory()->create()->delete();

    $this->assertDatabaseEmpty('redirects');
})->with([Product::class, Post::class, Page::class]);

it('never redirects records without a page of their own', function (Closure $create) {
    $record = $create();

    $record->update(['slug' => 'moi']);
    $record->delete();

    $this->assertDatabaseEmpty('redirects');
})->with([
    'post category' => fn () => Category::factory()->post()->create(),
    'system page' => fn () => Page::factory()->published()->create(['type' => PageType::System]),
]);

it('drops the redirect of an address that has public content again', function (Closure $publish, string $path) {
    Redirect::factory()->create(['from_path' => $path]);

    $publish();

    $this->assertDatabaseEmpty('redirects');
})->with([
    'new product' => [fn () => Product::factory()->published()->create(['slug' => 'ke']), '/san-pham/ke'],
    'draft being published' => [fn () => Post::factory()->create(['slug' => 'bai'])->update(['status' => PublishStatus::Published]), '/tin-tuc/bai'],
    'new category' => [fn () => Category::factory()->create(['slug' => 'loai']), '/danh-muc/loai'],
]);

it('keeps the redirect while the content at that address is a draft', function () {
    Redirect::factory()->create(['from_path' => '/san-pham/ke']);

    Product::factory()->create(['slug' => 'ke']);

    expect(Redirect::count())->toBe(1);
});
