<?php

use App\Models\Category;
use App\Models\Product;
use Livewire\Volt\Volt;

beforeEach(function () {
    $this->withoutVite();
});

/**
 * A published product with the given name in the category.
 */
function productIn(Category $category, string $name): Product
{
    return Product::factory()->published()->for($category)->create(['name' => $name]);
}

it('lists the products of the category and its visible sub-categories', function () {
    $root = Category::factory()->create(['slug' => 'ke-kho']);
    $child = Category::factory()->for($root, 'parent')->create();
    $hidden = Category::factory()->for($root, 'parent')->create(['is_visible' => false]);
    productIn($root, 'Hàng ở gốc');
    productIn($child, 'Hàng ở con');
    productIn($hidden, 'Hàng ở nhánh ẩn');
    productIn(Category::factory()->create(), 'Hàng nơi khác');

    $this->get('/danh-muc/ke-kho')
        ->assertOk()
        ->assertSee('Hàng ở gốc')
        ->assertSee('Hàng ở con')
        ->assertDontSee('Hàng ở nhánh ẩn')
        ->assertDontSee('Hàng nơi khác');
});

it('shows its heading, breadcrumb, meta tags and sub-category filters', function () {
    $root = Category::factory()->create(['name' => 'Kệ kho', 'slug' => 'ke-kho']);
    $category = Category::factory()->for($root, 'parent')->create([
        'name' => 'Kệ trung tải',
        'slug' => 'ke-trung-tai',
        'description' => "Dòng một\nDòng hai",
    ]);
    Category::factory()->for($category, 'parent')->create(['name' => 'Kệ ba tầng', 'slug' => 'ke-ba-tang']);

    $this->get('/danh-muc/ke-trung-tai')
        ->assertSee('<title>Kệ trung tải - ', false)
        ->assertSee('<meta name="description" content="Dòng một Dòng hai">', false)
        ->assertSee('<h1 class="text-2xl font-bold">Kệ trung tải</h1>', false)
        ->assertSee("<p class=\"mt-3 whitespace-pre-line\">Dòng một\nDòng hai</p>", false)
        ->assertSeeInOrder(['aria-label="Breadcrumb"', route('products.index'), '/danh-muc/ke-kho', 'aria-current="page">Kệ trung tải'], false)
        ->assertSee('href="/danh-muc/ke-ba-tang" class="btn', false)
        ->assertSee('Tất cả sản phẩm');
});

it('keeps its own address in the page links after an update', function () {
    $category = Category::factory()->create(['slug' => 'ke-kho', 'description' => 'Lời mô tả']);
    Product::factory()->published()->for($category)->count(13)->create();
    $list = url('/danh-muc/ke-kho');

    Volt::test('categories.show', ['slug' => 'ke-kho'])
        ->assertSee('Lời mô tả')
        ->assertSeeHtml('href="'.$list.'?page=2"')
        ->set('sort', 'name')
        ->assertSeeHtml('href="'.$list.'?sort=name&amp;page=2"')
        ->call('nextPage')
        ->assertSeeHtml('href="'.$list.'?sort=name"')
        ->assertDontSee('Lời mô tả');
});

it('is gone for a category visitors may not open', function (string $slug) {
    $hidden = Category::factory()->create(['slug' => 'an', 'is_visible' => false]);
    Category::factory()->for($hidden, 'parent')->create(['slug' => 'con-cua-an']);
    Category::factory()->post()->create(['slug' => 'bai-viet']);

    $this->get('/danh-muc/'.$slug)->assertNotFound();
})->with(['hidden' => 'an', 'under a hidden one' => 'con-cua-an', 'for posts' => 'bai-viet', 'unknown' => 'khong-co']);

it('is gone on the next update once the category is hidden', function () {
    $category = Category::factory()->create(['slug' => 'ke-kho']);
    $component = Volt::test('categories.show', ['slug' => 'ke-kho']);

    $category->update(['is_visible' => false]);

    $component->set('sort', 'name')->assertNotFound();
});
