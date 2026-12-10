<?php

use App\Models\Post;
use App\Models\Product;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

it('returns related products by their sort order', function () {
    $post = Post::factory()->create();
    [$first, $second] = Product::factory()->count(2)->create();

    $post->products()->attach([
        $first->id => ['sort_order' => 2],
        $second->id => ['sort_order' => 1],
    ]);

    expect($post->products->modelKeys())->toBe([$second->id, $first->id]);
});

it('replaces the cover when a new one is added', function () {
    Storage::fake('public');
    $post = Post::factory()->create();
    $old = $post->addMedia(UploadedFile::fake()->image('old.jpg'))->toMediaCollection('cover');
    $oldPath = $old->getPathRelativeToRoot();

    $new = $post->addMedia(UploadedFile::fake()->image('new.jpg'))->toMediaCollection('cover');

    expect($post->refresh()->getMedia('cover')->modelKeys())->toBe([$new->id]);
    Storage::disk('public')->assertMissing($oldPath);
});
