<?php

use App\Enums\PublishStatus;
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

it('keeps drafts and hidden posts out of the published ones', function () {
    $published = Post::factory()->published()->create();
    Post::factory()->create();
    Post::factory()->create(['status' => PublishStatus::Hidden]);

    expect(Post::query()->published()->pluck('id')->all())->toBe([$published->id]);
});

it('relates the newest published posts of the same category', function () {
    $post = Post::factory()->published()->create();
    $sameCategory = Post::factory()->state(['category_id' => $post->category_id]);
    $older = $sameCategory->published()->create(['published_at' => now()->subDays(2)]);
    $newest = $sameCategory->published()->create(['published_at' => now()->subDay()]);
    $middle = $sameCategory->published()->create(['published_at' => now()->subDay()->subHour()]);
    $sameCategory->published()->create(['published_at' => now()->subDays(3)]);
    $sameCategory->create();
    Post::factory()->published()->create();

    expect($post->related()->modelKeys())->toBe([$newest->id, $middle->id, $older->id]);
});

it('relates the newest published posts to a post without a category', function () {
    $post = Post::factory()->published()->create(['category_id' => null]);
    $other = Post::factory()->published()->create();
    Post::factory()->create();

    expect($post->related()->modelKeys())->toBe([$other->id]);
});
