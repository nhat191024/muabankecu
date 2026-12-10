<?php

use App\Enums\PublishStatus;
use App\Models\ContactMessage;
use App\Models\Media;
use App\Models\Post;
use App\Models\Product;
use Illuminate\Database\QueryException;

it('casts the status and publication date', function () {
    $product = Product::factory()->published()->create()->refresh();

    expect($product->status)->toBe(PublishStatus::Published)
        ->and($product->published_at)->toBeInstanceOf(DateTimeInterface::class);
});

it('returns images by their sort order', function () {
    $product = Product::factory()->create();
    [$first, $second] = Media::factory()->count(2)->create();

    $product->images()->attach([
        $first->id => ['sort_order' => 2],
        $second->id => ['sort_order' => 1],
    ]);

    expect($product->images->modelKeys())->toBe([$second->id, $first->id]);
});

it('rejects deleting media used as a product image', function () {
    $media = Media::factory()->create();
    Product::factory()->create()->images()->attach($media);

    expect(fn () => $media->delete())->toThrow(QueryException::class);
});

it('keeps contact messages and removes links when deleted', function () {
    $product = Product::factory()->create();
    $product->images()->attach(Media::factory()->create());
    $product->posts()->attach(Post::factory()->create());
    $message = ContactMessage::factory()->for($product)->create();

    $product->delete();

    expect($message->refresh()->product_id)->toBeNull();
    $this->assertDatabaseEmpty('product_images');
    $this->assertDatabaseEmpty('post_products');
});
