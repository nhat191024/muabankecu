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
