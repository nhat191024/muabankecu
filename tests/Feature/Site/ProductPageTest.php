<?php

use App\Enums\PublishStatus;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->withoutVite();
    Storage::fake('public');
});

it('shows the product information under its breadcrumb', function () {
    $root = Category::factory()->create(['name' => 'Kệ kho', 'slug' => 'ke-kho']);
    $category = Category::factory()->for($root, 'parent')->create(['name' => 'Kệ trung tải', 'slug' => 'ke-trung-tai']);
    $product = Product::factory()->published()->for($category)->create([
        'name' => 'Kệ V lỗ',
        'code' => 'KV-100',
        'short_description' => 'Chịu tải 200kg',
        'description' => '<p>Mô tả đầy đủ</p>',
    ]);

    $this->get('/san-pham/'.$product->slug)
        ->assertOk()
        ->assertSee('<title>Kệ V lỗ - ', false)
        ->assertSee('<meta name="description" content="Chịu tải 200kg">', false)
        ->assertSee('<h1 class="text-2xl font-bold">Kệ V lỗ</h1>', false)
        ->assertSee('Mã: KV-100')
        ->assertSee('<p>Mô tả đầy đủ</p>', false)
        ->assertSeeInOrder(['aria-label="Breadcrumb"', route('products.index'), '/danh-muc/ke-kho', '/danh-muc/ke-trung-tai', 'aria-current="page">Kệ V lỗ'], false)
        ->assertSee('Danh mục: <a href="/danh-muc/ke-trung-tai"', false)
        ->assertDontSee('Sản phẩm liên quan');
});

it('is gone for a product visitors may not open', function (PublishStatus $status) {
    $product = Product::factory()->create(['status' => $status]);

    $this->get('/san-pham/'.$product->slug)->assertNotFound();
})->with(['draft' => PublishStatus::Draft, 'hidden' => PublishStatus::Hidden]);

it('is gone for an unknown address', function () {
    $this->get('/san-pham/khong-co')->assertNotFound();
});

it('stays open in a hidden category without linking to it', function () {
    $root = Category::factory()->create(['slug' => 'ke-kho']);
    $hidden = Category::factory()->for($root, 'parent')->create(['slug' => 'dang-an', 'is_visible' => false]);
    $product = Product::factory()->published()->for($hidden)->create();

    $this->get('/san-pham/'.$product->slug)
        ->assertOk()
        ->assertSee('/danh-muc/ke-kho', false)
        ->assertDontSee('/danh-muc/dang-an', false)
        ->assertDontSee('Danh mục: <a', false);
});

it('shows the large first image with thumbnails of all of them', function () {
    $product = Product::factory()->published()->create(['name' => 'Kệ V']);
    $first = $product->addMedia(UploadedFile::fake()->image('a.jpg', 900, 900))->toMediaCollection('images');
    $second = $product->addMedia(UploadedFile::fake()->image('b.jpg', 900, 900))->toMediaCollection('images');

    $this->get('/san-pham/'.$product->slug)
        ->assertSeeInOrder(['x-ref="main"', 'src="'.$first->getUrl('large').'"', 'alt="Kệ V"'], false)
        ->assertSee('href="'.$second->getUrl('large').'"', false)
        ->assertSee('src="'.$second->getUrl('thumb').'" alt="Kệ V - ảnh 2"', false);
});

it('leaves out the thumbnails of a single image', function () {
    $product = Product::factory()->published()->create();
    $media = $product->addMedia(UploadedFile::fake()->image('a.jpg', 900, 900))->toMediaCollection('images');

    $this->get('/san-pham/'.$product->slug)
        ->assertSee($media->getUrl('large'), false)
        ->assertDontSee($media->getUrl('thumb'), false);
});

it('holds the place of a product without images', function () {
    $product = Product::factory()->published()->create();

    $this->get('/san-pham/'.$product->slug)
        ->assertSee('aspect-square', false)
        ->assertDontSee('<img', false);
});

it('offers to call and chat when the numbers are set', function () {
    configureSite(['hotline' => '0900 000 111', 'zalo_phone' => '0900000222', 'address' => '12 Đường Số 3']);
    $product = Product::factory()->published()->create();

    $this->get('/san-pham/'.$product->slug)
        ->assertSeeInOrder(['Liên hệ mua hàng', 'tel:0900000111', 'Gọi ngay', 'https://zalo.me/0900000222', 'Nhắn Zalo', '12 Đường Số 3'], false);
});

it('leaves out the contact block without any contact details', function () {
    $product = Product::factory()->published()->create();

    $this->get('/san-pham/'.$product->slug)
        ->assertDontSee('Liên hệ mua hàng')
        ->assertDontSee('data-track', false);
});

it('shows related products of the same category', function () {
    $product = Product::factory()->published()->create(['name' => 'Đang xem']);
    $related = Product::factory()->published()->for($product->category)->create(['name' => 'Cùng loại']);

    $this->get('/san-pham/'.$product->slug)
        ->assertSeeInOrder(['Sản phẩm liên quan', 'href="/san-pham/'.$related->slug.'"', 'Cùng loại'], false);
});

it('strips scripts from the description and escapes the name', function () {
    $product = Product::factory()->published()->create([
        'name' => '<b>Kệ</b>',
        'slug' => 'ke',
        'description' => '<p onclick="alert(2)">Chữ</p><script>alert(1)</script>',
    ]);

    $this->get('/san-pham/'.$product->slug)
        ->assertSee('Chữ')
        ->assertDontSee('<script>alert(1)</script>', false)
        ->assertDontSee('onclick="alert(2)"', false)
        ->assertDontSee('<b>Kệ</b>', false);
});
