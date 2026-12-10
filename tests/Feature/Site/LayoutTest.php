<?php

use App\Models\Category;
use App\Models\MenuItem;
use App\Models\Page;
use App\Models\Setting;
use Database\Seeders\PageSeeder;

beforeEach(function () {
    $this->withoutVite();
});

/**
 * @param  array<string, string>  $settings
 */
function configureSite(array $settings): void
{
    foreach ($settings as $key => $value) {
        Setting::factory()->create(['setting_key' => $key, 'setting_value' => $value]);
    }
}

dataset('site pages', [
    'home' => ['/', 'Trang chủ'],
    'products' => ['/san-pham', 'Sản phẩm'],
    'posts' => ['/tin-tuc', 'Tin tức'],
    'contact' => ['/lien-he', 'Liên hệ'],
]);

it('opens on an empty database with default headings and no empty menus', function (string $path, string $title) {
    config(['app.name' => 'Kệ Cũ']);

    $this->get($path)
        ->assertOk()
        ->assertSee("<title>{$title} - Kệ Cũ</title>", false)
        ->assertSee('<h1 class="text-2xl font-bold">'.$title.'</h1>', false)
        ->assertDontSee('<meta name="description"', false)
        ->assertDontSee('aria-label="Menu chính"', false)
        ->assertDontSee('aria-controls="mobile-menu"', false)
        ->assertDontSee('data-track', false);
})->with('site pages');

it('takes the title, heading and description from the system page', function (string $path, string $title) {
    $this->seed(PageSeeder::class);
    Page::query()->where('title', $title)->firstOrFail()->update([
        'title' => "Tiêu đề {$title}",
        'meta_title' => "Thẻ {$title}",
        'meta_description' => "Mô tả {$title}",
    ]);
    configureSite(['site_name' => 'Kệ Sắt']);

    $this->get($path)
        ->assertOk()
        ->assertSee("<title>Thẻ {$title} - Kệ Sắt</title>", false)
        ->assertSee("<meta name=\"description\" content=\"Mô tả {$title}\">", false)
        ->assertSee('<h1 class="text-2xl font-bold">Tiêu đề '.$title.'</h1>', false);
})->with('site pages');

it('links the hotline and Zalo in the header, footer and floating buttons', function () {
    configureSite([
        'hotline' => '0900 000 111',
        'zalo_phone' => '0900000222',
        'email' => 'lienhe@example.com',
        'address' => '12 Đường Số 3',
    ]);

    $html = $this->get('/')
        ->assertOk()
        ->assertSee('12 Đường Số 3')
        ->assertSee('href="mailto:lienhe@example.com"', false)
        ->getContent();

    expect(substr_count($html, 'href="tel:0900000111"'))->toBe(3)
        ->and(substr_count($html, 'data-track="call"'))->toBe(3)
        ->and(substr_count($html, 'href="https://zalo.me/0900000222"'))->toBe(3)
        ->and(substr_count($html, 'data-track="zalo"'))->toBe(3);
});

it('leaves out the buttons of a number that is not set', function () {
    configureSite(['hotline' => '0900000111']);

    $this->get('/')
        ->assertSee('href="tel:0900000111"', false)
        ->assertDontSee('zalo.me', false)
        ->assertDontSee('data-track="zalo"', false);
});

it('shows the main menu in order without hidden branches, apart from the footer menu', function () {
    $news = MenuItem::factory()->create(['label' => 'Mục tin tức', 'sort_order' => 2]);
    MenuItem::factory()->create(['label' => 'Mục giới thiệu', 'sort_order' => 1]);
    MenuItem::factory()->for($news, 'parent')->create(['label' => 'Mục con của tin']);
    $hidden = MenuItem::factory()->create(['label' => 'Mục đang ẩn', 'is_visible' => false]);
    MenuItem::factory()->for($hidden, 'parent')->create(['label' => 'Con của mục ẩn']);
    MenuItem::factory()->footer()->create(['label' => 'Chính sách đổi trả']);

    $html = $this->get('/')
        ->assertSeeInOrder(['aria-label="Menu chính"', 'Mục giới thiệu', 'Mục tin tức', 'Mục con của tin'], false)
        ->assertSeeInOrder(['aria-label="Liên kết chân trang"', 'Chính sách đổi trả'], false)
        ->assertDontSee('Mục đang ẩn')
        ->assertDontSee('Con của mục ẩn')
        ->getContent();

    // The footer item stays out of the header, and so out of both main menus.
    expect(substr_count($html, 'Chính sách đổi trả'))->toBe(1);
});

it('marks the link of the page being viewed and flags links to other sites', function () {
    MenuItem::factory()->create(['url' => '/lien-he']);
    MenuItem::factory()->create(['url' => 'https://example.org/gian-hang']);

    $html = $this->get('/lien-he')->getContent();

    expect($html)
        ->toMatch('~href="/lien-he"\s+aria-current="page"~')
        ->toMatch('~href="https://example.org/gian-hang"\s+rel="noopener"~')
        ->not->toMatch('~href="https://example.org/gian-hang"\s+aria-current~');
});

it('lists the visible product categories only', function () {
    $racks = Category::factory()->create(['name' => 'Kệ kho hàng', 'slug' => 'ke-kho']);
    Category::factory()->for($racks, 'parent')->create(['name' => 'Kệ trung tải', 'slug' => 'ke-trung-tai']);
    $hidden = Category::factory()->create(['name' => 'Danh mục đang ẩn', 'is_visible' => false]);
    Category::factory()->for($hidden, 'parent')->create(['name' => 'Con của danh mục ẩn']);
    Category::factory()->post()->create(['name' => 'Danh mục bài viết']);

    $this->get('/')
        ->assertSeeInOrder(['Kệ kho hàng', 'Kệ trung tải'])
        ->assertSee('/danh-muc/ke-trung-tai', false)
        ->assertDontSee('Danh mục đang ẩn')
        ->assertDontSee('Con của danh mục ẩn')
        ->assertDontSee('Danh mục bài viết');
});

it('sends the header search to the product list as q', function () {
    $this->get('/')
        ->assertSee('action="'.route('products.index').'" method="get"', false)
        ->assertSee('name="q"', false);

    $this->get('/san-pham?q=k%E1%BB%87')->assertSee('value="kệ"', false);
});

it('ignores a search term that is not text', function () {
    $this->get('/san-pham?q[]=a')->assertOk();
});

it('shows a breadcrumb on inner pages but not on the home page', function () {
    $this->get('/tin-tuc')
        ->assertSeeInOrder(['aria-label="Breadcrumb"', 'Trang chủ', 'aria-current="page"', 'Tin tức'], false);

    $this->get('/')->assertDontSee('aria-label="Breadcrumb"', false);
});

it('escapes the settings and menu labels', function () {
    configureSite(['site_name' => '<b>Tên</b>', 'address' => '<script>alert(1)</script>']);
    MenuItem::factory()->create(['label' => '<img src=x onerror=alert(2)>']);
    Category::factory()->create(['name' => '<i>Danh mục</i>']);

    $this->get('/')
        ->assertOk()
        ->assertSee('&lt;b&gt;Tên&lt;/b&gt;', false)
        ->assertDontSee('<b>Tên</b>', false)
        ->assertDontSee('<script>alert(1)</script>', false)
        ->assertDontSee('<img src=x', false)
        ->assertDontSee('<i>Danh mục</i>', false);
});

it('shows the logo file in place of the site name', function () {
    $public = storage_path('framework/testing/public-'.uniqid());
    mkdir($public.'/images', recursive: true);
    file_put_contents($public.'/images/logo.png', 'logo');
    $this->app->usePublicPath($public);
    configureSite(['site_name' => 'Kệ Sắt']);

    $this->get('/')->assertSee('<img src="'.asset('images/logo.png').'" alt="Kệ Sắt"', false);

    unlink($public.'/images/logo.png');
    rmdir($public.'/images');
    rmdir($public);
});
