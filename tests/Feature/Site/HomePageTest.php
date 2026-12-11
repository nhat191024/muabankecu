<?php

use App\Models\Banner;
use App\Models\Category;
use App\Models\Page;
use App\Models\Post;
use App\Models\Product;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\PageSeeder;
use Database\Seeders\SiteContentSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->withoutVite();
    Storage::fake('public');
});

/**
 * A banner with an image.
 *
 * @param  array<string, mixed>  $attributes
 */
function bannerWithImage(array $attributes): Banner
{
    $banner = Banner::factory()->create($attributes);
    $banner->addMedia(UploadedFile::fake()->image('banner.jpg', 1600, 700))->toMediaCollection('image');

    return $banner;
}

it('shows the visible banners in order, loading the first one at once', function () {
    bannerWithImage(['title' => 'Banner sau', 'sort_order' => 2, 'link_url' => null]);
    bannerWithImage(['title' => 'Banner đầu', 'sort_order' => 1, 'link_url' => 'https://example.org/uu-dai']);
    bannerWithImage(['title' => 'Banner đã tắt', 'is_visible' => false]);

    $html = $this->get('/')
        ->assertOk()
        ->assertSeeInOrder(['aria-label="Banner"', 'alt="Banner đầu"', 'alt="Banner sau"'], false)
        ->assertSee('aria-label="Banner sau"', false)
        ->assertDontSee('Banner đã tắt')
        ->getContent();

    expect($html)
        ->toMatch('~href="https://example.org/uu-dai"\s+rel="noopener"~')
        ->and(substr_count($html, 'fetchpriority="high"'))->toBe(1)
        ->and(substr_count($html, 'loading="lazy"'))->toBe(1);
});

it('shows a single banner without slide buttons', function () {
    bannerWithImage(['title' => 'Một banner']);

    $this->get('/')
        ->assertSee('Một banner')
        ->assertDontSee('x-on:click="move(1)"', false);
});

it('shows the service introduction written on the home page', function () {
    $this->seed(PageSeeder::class);
    Page::query()->where('slug', 'home')->firstOrFail()->update(['content' => '<p>Thu mua kệ cũ tận nơi</p>']);

    $this->get('/')->assertSee('<p>Thu mua kệ cũ tận nơi</p>', false);
});

it('draws the text under each second heading as a numbered block', function () {
    $this->seed(PageSeeder::class);
    configureSite(['hotline' => '0900000111']);
    Page::query()->where('slug', 'home')->firstOrFail()->update([
        'content' => '<p>Lời mở đầu</p><blockquote><p>Khẩu hiệu</p></blockquote>'
            .'<h2>Nhãn nhỏ | Đầu mục một</h2><p>Nội dung một</p>'
            .'<h2>Đầu mục hai</h2><p>Nội dung hai</p>',
    ]);

    $this->get('/')
        ->assertOk()
        ->assertSeeInOrder([
            '</h1>', 'Lời mở đầu', 'href="tel:0900000111"', 'Khẩu hiệu',
            '>I</span>', 'Nhãn nhỏ</p>', '>Đầu mục một</h2>', 'Nội dung một',
            '>II</span>', '>Đầu mục hai</h2>', 'Nội dung hai',
        ], false)
        ->assertDontSee('>Nhãn nhỏ |', false);
});

it('starts a new site with text and search descriptions of its own', function () {
    $this->seed(DatabaseSeeder::class);

    $this->get('/')
        ->assertOk()
        ->assertSee('<title>Thanh lý kệ trung tải cũ giá rẻ toàn quốc - ', false)
        ->assertSee('<meta name="description" content="Thu mua, thanh lý kệ trung tải', false)
        ->assertSee('>Thu Mua - Thanh Lý Kệ Cũ Toàn Quốc</h1>', false)
        ->assertSee('href="tel:0924418888"', false)
        ->assertSee('href="https://zalo.me/0924418888"', false)
        ->assertSee('Thanh lý kệ khuôn cũ');

    $this->get('/san-pham')->assertSee('<title>Kệ trung tải, kệ pallet cũ thanh lý - ', false);
});

it('keeps what was written in the admin panel when seeded again', function () {
    $this->seed(PageSeeder::class);
    $home = Page::query()->where('slug', 'home')->firstOrFail();
    $home->update(['title' => 'Tiêu đề riêng', 'content' => '<p>Bài của tôi</p>']);

    $this->seed(SiteContentSeeder::class);

    expect($home->refresh())
        ->title->toBe('Tiêu đề riêng')
        ->content->toBe('<p>Bài của tôi</p>')
        ->meta_title->not->toBeEmpty();
});

it('shows the eight newest products of each top category and its visible branch', function () {
    $racks = Category::factory()->create(['name' => 'Kệ kho', 'slug' => 'ke-kho']);
    $child = Category::factory()->for($racks, 'parent')->create();
    $hidden = Category::factory()->for($racks, 'parent')->create(['is_visible' => false]);
    Category::factory()->create(['name' => 'Danh mục trống', 'slug' => 'trong']);
    $product = fn (Category $category, string $name, int $daysAgo) => Product::factory()->published()->for($category)
        ->create(['name' => $name, 'published_at' => now()->subDays($daysAgo)]);
    $product($child, 'Hàng một', 1);
    $product($racks, 'Hàng hai', 2);
    $product($racks, 'Hàng ba', 3);
    $product($racks, 'Hàng bốn', 4);
    foreach (['năm' => 5, 'sáu' => 6, 'bảy' => 7, 'tám' => 8, 'chín' => 9] as $name => $daysAgo) {
        $product($racks, "Hàng {$name}", $daysAgo);
    }
    $product($hidden, 'Hàng nhánh ẩn', 0);
    Product::factory()->for($racks)->create(['name' => 'Hàng nháp']);

    $this->get('/')
        ->assertSeeInOrder(['>Kệ kho</h2>', 'href="/danh-muc/ke-kho" class="btn', 'Xem thêm', 'Hàng một', 'Hàng hai', 'Hàng ba', 'Hàng bốn', 'Hàng tám'], false)
        ->assertDontSee('Hàng chín')
        ->assertDontSee('Hàng nhánh ẩn')
        ->assertDontSee('Hàng nháp')
        ->assertDontSee('>Danh mục trống</h2>', false);
});

it('shows the three newest published posts', function () {
    foreach (['Tin một' => 1, 'Tin hai' => 2, 'Tin ba' => 3, 'Tin bốn' => 4] as $title => $daysAgo) {
        Post::factory()->published()->create(['title' => $title, 'published_at' => now()->subDays($daysAgo)]);
    }
    Post::factory()->create(['title' => 'Tin nháp']);

    $this->get('/')
        ->assertSeeInOrder(['Tin tức mới', 'href="'.route('posts.index').'"', 'Tin một', 'Tin hai', 'Tin ba'], false)
        ->assertDontSee('Tin bốn')
        ->assertDontSee('Tin nháp');
});

it('leaves out every section that has nothing to show', function () {
    $this->get('/')
        ->assertOk()
        ->assertDontSee('aria-label="Banner"', false)
        ->assertDontSee('class="typeset', false)
        ->assertDontSee('Xem thêm')
        ->assertDontSee('Tin tức mới')
        ->assertDontSee('Gọi ngay');
});

it('does not query more for more products and posts', function () {
    $category = Category::factory()->create();
    $create = function (int $count) use ($category): void {
        foreach (Product::factory()->published()->for($category)->count($count)->create() as $product) {
            $product->addMedia(UploadedFile::fake()->image('a.jpg', 50, 50))->toMediaCollection('images');
        }
        foreach (Post::factory()->published()->count($count)->create() as $post) {
            $post->addMedia(UploadedFile::fake()->image('a.jpg', 50, 50))->toMediaCollection('cover');
        }
    };
    $countQueries = function (): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->get('/')->assertOk();

        return count(DB::getQueryLog());
    };

    $create(1);
    // The first request fills the settings cache.
    $this->get('/');
    $before = $countQueries();
    $create(3);

    expect($countQueries())->toBe($before);
});
