<?php

use App\Models\Media;
use App\Models\Post;
use App\Models\Product;

it('returns related products by their sort order', function () {
    $post = Post::factory()->create();
    [$first, $second] = Product::factory()->count(2)->create();

    $post->products()->attach([
        $first->id => ['sort_order' => 2],
        $second->id => ['sort_order' => 1],
    ]);

    expect($post->products->modelKeys())->toBe([$second->id, $first->id]);
});

it('clears its cover when the media is deleted', function () {
    $cover = Media::factory()->create();
    $post = Post::factory()->for($cover, 'coverMedia')->create();

    $cover->delete();

    expect($post->refresh()->cover_media_id)->toBeNull();
});
