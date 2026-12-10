<?php

use App\Models\Category;
use App\Models\Post;
use App\Models\Product;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->withoutVite();
});

it('asks the database no more for many records than for a few', function (string $path) {
    $category = Category::factory()->create(['slug' => 'ke-kho']);
    $post = Post::factory()->published()->create(['slug' => 'tin-moi']);
    $add = function (int $count) use ($category, $post): void {
        $post->products()->attach(Product::factory()->count($count)->published()->for($category)->create());
        Post::factory()->count($count)->published()->create();
    };

    $add(2);
    Product::query()->firstOrFail()->update(['slug' => 'ke-v']);
    // Warms the cached settings, which would otherwise be counted once.
    $this->get($path)->assertOk();

    $count = function () use ($path): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->get($path)->assertOk();

        return count(DB::getQueryLog());
    };
    $few = $count();
    $add(4);

    expect($count())->toBe($few);
})->with(['/', '/san-pham', '/danh-muc/ke-kho', '/san-pham/ke-v', '/tin-tuc', '/tin-tuc/tin-moi', '/sitemap.xml']);
