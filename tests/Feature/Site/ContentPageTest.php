<?php

use App\Enums\PageType;
use App\Enums\PublishStatus;
use App\Models\Page;
use Database\Seeders\PageSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->withoutVite();
    Storage::fake('public');
});

it('shows a published static or area page', function (PageType $type) {
    configureSite(['hotline' => '0900000111']);
    $page = Page::factory()->published()->create([
        'type' => $type,
        'area_name' => $type === PageType::Area ? 'Bình Dương' : null,
        'title' => 'Thu mua kệ cũ',
        'slug' => 'thu-mua-ke-cu',
        'content' => '<p>Nội dung trang</p>',
        'meta_description' => 'Mô tả trang',
    ]);
    $cover = $page->addMedia(UploadedFile::fake()->image('c.jpg', 900, 600))->toMediaCollection('cover');

    $this->get('/thu-mua-ke-cu')
        ->assertOk()
        ->assertSee('<title>Thu mua kệ cũ - ', false)
        ->assertSee('<meta name="description" content="Mô tả trang">', false)
        ->assertSeeInOrder(['aria-label="Breadcrumb"', 'aria-current="page">Thu mua kệ cũ'], false)
        ->assertSee('<h1 class="text-2xl font-bold">Thu mua kệ cũ</h1>', false)
        ->assertSee('src="'.$cover->getUrl('large').'"', false)
        ->assertSee('<p>Nội dung trang</p>', false)
        ->assertSee('Liên hệ mua hàng');
})->with(['static' => PageType::Static, 'area' => PageType::Area]);

it('is gone for a draft or hidden page', function (PublishStatus $status) {
    Page::factory()->create(['slug' => 'gioi-thieu', 'status' => $status]);

    $this->get('/gioi-thieu')->assertNotFound();
})->with(['draft' => PublishStatus::Draft, 'hidden' => PublishStatus::Hidden]);

it('is gone for a system page and an unknown address', function (string $path) {
    $this->seed(PageSeeder::class);

    $this->get($path)->assertNotFound();
})->with(['system' => '/home', 'unknown' => '/khong-co']);

it('leaves the addresses of the site and the panel alone', function () {
    foreach (['admin', 'up', 'san-pham', 'tin-tuc', 'lien-he'] as $slug) {
        Page::factory()->published()->create(['slug' => $slug, 'title' => "Trang chiếm {$slug}"]);
    }

    $this->get('/admin')->assertRedirect('/admin/login');
    $this->get('/up')->assertOk()->assertDontSee('Trang chiếm up');

    foreach (['san-pham', 'tin-tuc', 'lien-he'] as $slug) {
        $this->get('/'.$slug)->assertOk()->assertDontSee("Trang chiếm {$slug}");
    }
});

it('strips scripts from the content and escapes the title', function () {
    Page::factory()->published()->create([
        'slug' => 'chinh-sach',
        'title' => '<b>Chính sách</b>',
        'content' => '<p onclick="alert(2)">Điều khoản</p><script>alert(1)</script>',
    ]);

    $this->get('/chinh-sach')
        ->assertSee('Điều khoản')
        ->assertDontSee('<script>alert(1)</script>', false)
        ->assertDontSee('onclick="alert(2)"', false)
        ->assertDontSee('<b>Chính sách</b>', false);
});
