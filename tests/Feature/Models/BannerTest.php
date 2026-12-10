<?php

use App\Models\Banner;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

it('shows the visible banners that have an image, in order', function () {
    Storage::fake('public');
    $withImage = function (array $attributes): Banner {
        $banner = Banner::factory()->create($attributes);
        $banner->addMedia(UploadedFile::fake()->image('b.jpg', 100, 50))->toMediaCollection('image');

        return $banner;
    };
    $second = $withImage(['sort_order' => 2]);
    $first = $withImage(['sort_order' => 1]);
    $withImage(['is_visible' => false]);
    Banner::factory()->create();

    expect(Banner::shown()->modelKeys())->toBe([$first->id, $second->id]);
});
