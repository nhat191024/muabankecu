<?php

use App\Enums\PublishStatus;
use App\Models\Category;
use App\Models\Page;
use App\Models\Product;
use Database\Seeders\PageSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    $this->withoutVite();
    Storage::fake('public');
});

it('shows each published product as a card with image, name, code and one link', function () {
    $product = Product::factory()->published()->create(['name' => 'Kệ sắt V lỗ', 'code' => 'KV-100']);
    $media = $product->addMedia(UploadedFile::fake()->image('shelf.jpg', 900, 900))->toMediaCollection('images');
    Product::factory()->create(['name' => 'Sản phẩm nháp']);
    Product::factory()->create(['name' => 'Sản phẩm đã ẩn', 'status' => PublishStatus::Hidden]);

    $html = $this->get('/san-pham')
        ->assertOk()
        ->assertSee('Kệ sắt V lỗ')
        ->assertSee('Mã: KV-100')
        ->assertSee('srcset="'.$media->getUrl('thumb').' 400w, '.$media->getUrl('medium').' 800w"', false)
        ->assertSee('alt="Kệ sắt V lỗ"', false)
        ->assertDontSee('Sản phẩm nháp')
        ->assertDontSee('Sản phẩm đã ẩn')
        ->getContent();

    expect(substr_count($html, 'href="/san-pham/'.$product->slug.'"'))->toBe(1);
});

it('asks to call the hotline of the settings in place of a price', function () {
    configureSite(['hotline' => '0900000111']);
    Product::factory()->published()->create();

    $this->get('/san-pham')
        ->assertOk()
        ->assertSee('Liên hệ: 0900000111')
        ->assertDontSee('Giá:');
});

it('shows contact alone on a card when there is no hotline', function () {
    Product::factory()->published()->create();

    $this->get('/san-pham')
        ->assertOk()
        ->assertSee('Liên hệ</p>', false)
        ->assertDontSee('Liên hệ:');
});

it('loads the pictures of the first row at once and the rest when scrolled to', function () {
    foreach (Product::factory()->count(6)->published()->create() as $product) {
        $product->addMedia(UploadedFile::fake()->image('shelf.jpg', 100, 100))->toMediaCollection('images');
    }

    $html = $this->get('/san-pham')->assertOk()->getContent();

    expect(substr_count($html, 'srcset='))->toBe(6)
        ->and(substr_count($html, 'loading="lazy"'))->toBe(2);
});

it('holds the place of a missing image', function () {
    Product::factory()->published()->create();

    $this->get('/san-pham')
        ->assertSee('aspect-square', false)
        ->assertDontSee('<img', false);
});

it('sorts by newest unless the name order is asked for', function () {
    Product::factory()->published()->create(['name' => 'An cũ', 'published_at' => now()->subDay()]);
    Product::factory()->published()->create(['name' => 'Bình mới']);

    $this->get('/san-pham')->assertSeeInOrder(['Bình mới', 'An cũ']);
    $this->get('/san-pham?sort=name')
        ->assertSeeInOrder(['An cũ', 'Bình mới'])
        ->assertSee('<option value="name" selected>', false);
    Livewire::withQueryParams(['sort' => 'price'])->test('products.index')->assertSet('sort', 'newest');
});

it('puts twelve products on a page', function () {
    Product::factory()->published()->count(12)->create();
    Product::factory()->published()->create(['name' => 'Cũ nhất', 'published_at' => now()->subYear()]);

    $this->get('/san-pham')
        ->assertDontSee('Cũ nhất')
        ->assertSee('href="'.route('products.index').'?page=2"', false);

    $this->get('/san-pham?page=2')
        ->assertSee('Cũ nhất')
        ->assertSee('href="'.route('products.index').'"', false)
        ->assertDontSee('?page=1"', false);
});

it('keeps the search and sort in real page links, before and after an update', function () {
    Product::factory()->published()->count(25)->sequence(fn ($sequence) => ['name' => "Kệ {$sequence->index}", 'slug' => "ke-{$sequence->index}"])->create();
    $list = route('products.index').'?q=ke&amp;sort=name';

    Livewire::withQueryParams(['q' => 'ke', 'sort' => 'name'])
        ->test('products.index')
        ->assertSeeHtml('href="'.$list.'&amp;page=2"')
        ->call('nextPage')
        ->assertSet('paginators.page', 2)
        ->assertSeeHtml('href="'.$list.'"')
        ->assertSeeHtml('href="'.$list.'&amp;page=3"')
        ->assertDontSeeHtml('livewire/update');
});

it('returns to the first page when the sort order changes', function () {
    Product::factory()->published()->count(13)->create();

    Livewire::withQueryParams(['page' => 2])
        ->test('products.index')
        ->assertSet('paginators.page', 2)
        ->set('sort', 'name')
        ->assertSet('paginators.page', 1);
});

it('lists the matches of a search and says what was searched', function () {
    Product::factory()->published()->create(['name' => 'Kệ sắt', 'slug' => 'ke-sat']);
    Product::factory()->published()->create(['name' => 'Bàn gỗ', 'slug' => 'ban-go']);

    $this->get('/san-pham?q=ke+sat')
        ->assertSee('Kết quả cho “ke sat”')
        ->assertSee('Kệ sắt')
        ->assertDontSee('Bàn gỗ');
});

it('offers every product and the hotline when nothing matches', function () {
    configureSite(['hotline' => '0900000111']);
    Product::factory()->published()->create(['name' => 'Kệ sắt']);

    $this->get('/san-pham?q=khong-co-gi')
        ->assertSee('Không có sản phẩm nào')
        ->assertSee('href="'.route('products.index').'"', false)
        ->assertSee('để được tư vấn')
        ->assertDontSee('Kệ sắt');
});

it('shows the system page text on the first page of the unfiltered list only', function () {
    $this->seed(PageSeeder::class);
    Page::query()->where('slug', 'san-pham')->firstOrFail()->update(['content' => '<p>Lời giới thiệu kho</p>']);
    Product::factory()->published()->count(13)->create();

    $this->get('/san-pham')->assertSee('<p>Lời giới thiệu kho</p>', false);
    $this->get('/san-pham?page=2')->assertDontSee('<p>Lời giới thiệu kho</p>', false);
    $this->get('/san-pham?q=ke')->assertDontSee('<p>Lời giới thiệu kho</p>', false);
});

it('filters by the visible top level categories, keeping the search', function () {
    $racks = Category::factory()->create(['slug' => 'ke-kho']);
    Category::factory()->for($racks, 'parent')->create(['slug' => 'ke-con']);

    $this->get('/san-pham?q=ke')
        ->assertSee('href="/danh-muc/ke-kho?q=ke" class="btn', false)
        ->assertDontSee('href="/danh-muc/ke-con?q=ke"', false);
});

it('ignores query parameters of the wrong type', function () {
    $this->get('/san-pham?q[]=a&sort[]=x&page[]=2')->assertOk();
});

it('does not query more for more products', function () {
    $create = function (int $count): void {
        foreach (Product::factory()->published()->count($count)->create() as $product) {
            $product->addMedia(UploadedFile::fake()->image('a.jpg', 50, 50))->toMediaCollection('images');
        }
    };
    $countQueries = function (): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->get('/san-pham')->assertOk();

        return count(DB::getQueryLog());
    };

    $create(2);
    // The first request fills the settings cache.
    $this->get('/san-pham');
    $before = $countQueries();
    $create(4);

    expect($countQueries())->toBe($before);
});
