<?php

use App\Enums\PublishStatus;
use App\Models\Post;
use App\Models\Product;

it('records the first publication and keeps that date afterwards', function (string $model) {
    $this->freezeSecond();
    $record = $model::factory()->create();
    expect($record->published_at)->toBeNull();

    $record->update(['status' => PublishStatus::Published]);
    $firstPublished = now();
    expect($record->refresh()->published_at?->equalTo($firstPublished))->toBeTrue();

    $this->travel(2)->days();
    $record->update(['status' => PublishStatus::Hidden]);
    $record->update(['status' => PublishStatus::Published]);

    expect($record->refresh()->published_at?->equalTo($firstPublished))->toBeTrue();
})->with([Product::class, Post::class]);

it('keeps a publication date chosen in advance', function () {
    $date = now()->subYear()->startOfSecond();

    $product = Product::factory()->create(['status' => PublishStatus::Published, 'published_at' => $date]);

    expect($product->refresh()->published_at?->equalTo($date))->toBeTrue();
});
