<?php

use App\Models\Page;
use App\Models\Post;
use App\Models\Product;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

dataset('models with content', [
    'product' => [Product::class, 'description'],
    'post' => [Post::class, 'content'],
    'page' => [Page::class, 'content'],
]);

it('keeps editor images in the content collection', function (string $model, string $column) {
    $provider = (new $model)->getRichContentAttribute($column)?->getFileAttachmentProvider();

    expect($provider?->getCollection())->toBe('content');
})->with('models with content');

it('renders only images that belong to the record', function (string $model, string $column) {
    Storage::fake('public');
    [$record, $other] = $model::factory()->count(2)->create();
    $own = $record->addMedia(UploadedFile::fake()->image('own.jpg'))->toMediaCollection('content');
    $foreign = $other->addMedia(UploadedFile::fake()->image('foreign.jpg'))->toMediaCollection('content');
    $record->update([$column => "<p><img data-id=\"{$own->uuid}\"><img data-id=\"{$foreign->uuid}\"></p>"]);

    $html = $record->renderRichContent($column);

    expect($html)->toContain($own->getUrl('large'))
        ->not->toContain($foreign->getUrl('large'))
        ->not->toContain($foreign->getUrl());
})->with('models with content');
