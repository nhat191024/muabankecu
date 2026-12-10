<?php

use App\Models\Banner;
use App\Models\Category;
use App\Models\Page;
use App\Models\Post;
use App\Models\Product;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\MediaCollections\Exceptions\FileUnacceptableForCollection;

beforeEach(function () {
    Storage::fake('public');
});

it('makes WebP copies of an uploaded image', function () {
    $product = Product::factory()->create();

    $media = $product->addMedia(UploadedFile::fake()->image('shelf.jpg', 2000, 1500))->toMediaCollection('images');

    expect($media->model_type)->toBe('product');

    foreach (['thumb' => 400, 'medium' => 800, 'large' => 1600] as $conversion => $width) {
        $path = $media->getPathRelativeToRoot($conversion);

        expect($path)->toEndWith('.webp');
        Storage::disk('public')->assertExists($path);
        expect(getimagesize(Storage::disk('public')->path($path))[0])->toBe($width);
    }
});

it('does not enlarge a small image', function () {
    $product = Product::factory()->create();

    $media = $product->addMedia(UploadedFile::fake()->image('small.png', 300, 200))->toMediaCollection('images');

    $path = Storage::disk('public')->path($media->getPathRelativeToRoot('large'));
    expect(getimagesize($path)[0])->toBe(300);
});

it('rejects a file that is not an image', function (string $model, string $collection) {
    $record = $model::factory()->create();
    $file = UploadedFile::fake()->createWithContent('catalog.pdf', "%PDF-1.4\n%%EOF");

    expect(fn () => $record->addMedia($file)->toMediaCollection($collection))
        ->toThrow(FileUnacceptableForCollection::class);

    $this->assertDatabaseEmpty('media');
})->with([
    [Product::class, 'images'],
    [Product::class, 'og'],
    [Product::class, 'content'],
    [Post::class, 'cover'],
    [Post::class, 'og'],
    [Post::class, 'content'],
    [Page::class, 'cover'],
    [Page::class, 'og'],
    [Page::class, 'content'],
    [Category::class, 'og'],
    [Banner::class, 'image'],
]);
