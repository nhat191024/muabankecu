<?php

use App\Enums\PublishStatus;
use App\Models\ContactMessage;
use App\Models\Post;
use App\Models\Product;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

it('casts the status and publication date', function () {
    $product = Product::factory()->published()->create()->refresh();

    expect($product->status)->toBe(PublishStatus::Published)
        ->and($product->published_at)->toBeInstanceOf(DateTimeInterface::class);
});

it('returns images by their sort order', function () {
    Storage::fake('public');
    $product = Product::factory()->create();
    $first = $product->addMedia(UploadedFile::fake()->image('first.jpg'))->toMediaCollection('images');
    $second = $product->addMedia(UploadedFile::fake()->image('second.jpg'))->toMediaCollection('images');

    Media::setNewOrder([$second->id, $first->id]);

    expect($product->refresh()->getMedia('images')->modelKeys())->toBe([$second->id, $first->id]);
});

it('keeps contact messages and removes images and links when deleted', function () {
    Storage::fake('public');
    $product = Product::factory()->create();
    $image = $product->addMedia(UploadedFile::fake()->image('front.jpg'))->toMediaCollection('images');
    $path = $image->getPathRelativeToRoot();
    $product->posts()->attach(Post::factory()->create());
    $message = ContactMessage::factory()->for($product)->create();

    $product->delete();

    expect($message->refresh()->product_id)->toBeNull();
    $this->assertDatabaseEmpty('media');
    $this->assertDatabaseEmpty('post_products');
    Storage::disk('public')->assertMissing($path);
});

it('searches names, codes and slugs, with or without accents', function (string $term, array $expected) {
    Product::factory()->create(['name' => 'Kệ sắt V lỗ', 'code' => 'KV-100', 'slug' => 'ke-sat-v-lo']);
    Product::factory()->create(['name' => 'Kệ gỗ 50% sức tải', 'code' => 'KG_200', 'slug' => 'ke-go']);

    expect(Product::query()->matching($term)->orderBy('id')->pluck('code')->all())->toBe($expected);
})->with([
    'accented name' => ['sắt', ['KV-100']],
    'without accents' => ['ke sat', ['KV-100']],
    'shared word' => ['kệ', ['KV-100', 'KG_200']],
    'every word must match' => ['kệ nhôm', []],
    'words in any order' => ['lỗ kệ', ['KV-100']],
    'code' => ['kv-1', ['KV-100']],
    'percent is literal' => ['%', ['KG_200']],
    'underscore is literal' => ['_', ['KG_200']],
    'blank term' => ['   ', ['KV-100', 'KG_200']],
]);

it('reads only the first hundred characters of a search term', function () {
    Product::factory()->create(['name' => 'Kệ sắt']);

    expect(Product::query()->matching(str_repeat(' ', 100).'không-có')->count())->toBe(1);
});

it('keeps drafts and hidden products out of the published ones', function () {
    $published = Product::factory()->published()->create();
    Product::factory()->create();
    Product::factory()->create(['status' => PublishStatus::Hidden]);

    expect(Product::query()->published()->pluck('id')->all())->toBe([$published->id]);
});

it('relates the newest published products of the same category', function () {
    $product = Product::factory()->published()->create();
    $sameCategory = Product::factory()->for($product->category);
    $older = $sameCategory->published()->count(3)->create(['published_at' => now()->subDays(2)]);
    $newest = $sameCategory->published()->create(['published_at' => now()->subDay()]);
    $oldest = $sameCategory->published()->create(['published_at' => now()->subDays(3)]);
    $sameCategory->create();
    Product::factory()->published()->create();

    $ids = $product->related()->pluck('id')->all();

    expect($ids)->toHaveCount(4)
        ->and($ids[0])->toBe($newest->id)
        ->and($ids)->not->toContain($product->id, $oldest->id)
        ->toContain(...$older->modelKeys());
});
