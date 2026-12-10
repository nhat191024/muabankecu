<?php

use App\Enums\PublishStatus;
use App\Filament\Resources\Products\Pages\CreateProduct;
use App\Filament\Resources\Products\Pages\EditProduct;
use App\Filament\Resources\Products\Pages\ListProducts;
use App\Filament\Resources\Products\ProductResource;
use App\Models\Category;
use App\Models\Product;
use App\Models\Redirect;
use Filament\Actions\DeleteAction;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

it('keeps accounts without permission out', function () {
    $this->actingAs(userWithPermissions())
        ->get(ProductResource::getUrl('index'))
        ->assertForbidden();
});

it('lets a role that may view products open the list but not create one', function () {
    $this->actingAs(userWithPermissions('ViewAny:Product'));

    $this->get(ProductResource::getUrl('index'))->assertOk();
    $this->get(ProductResource::getUrl('create'))->assertForbidden();
});

it('creates a draft product', function () {
    $this->actingAs(superAdmin());
    $category = Category::factory()->create();

    Livewire::test(CreateProduct::class)
        ->fillForm(['category_id' => $category->getKey(), 'code' => 'KE-01', 'name' => 'Kệ sắt cũ'])
        ->call('create')
        ->assertHasNoFormErrors();

    $product = Product::sole();
    expect($product->slug)->toBe('ke-sat-cu')
        ->and($product->category_id)->toBe($category->getKey())
        ->and($product->status)->toBe(PublishStatus::Draft)
        ->and($product->published_at)->toBeNull();
});

it('records when a product is first published', function () {
    $this->actingAs(superAdmin());

    Livewire::test(CreateProduct::class)
        ->fillForm([
            'category_id' => Category::factory()->create()->getKey(),
            'code' => 'KE-01',
            'name' => 'Kệ sắt cũ',
            'status' => PublishStatus::Published,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Product::sole()->published_at)->not->toBeNull();
});

it('rejects a code that is taken and a category for posts', function () {
    $this->actingAs(superAdmin());
    Product::factory()->create(['code' => 'KE-01']);

    Livewire::test(CreateProduct::class)
        ->fillForm([
            'category_id' => Category::factory()->post()->create()->getKey(),
            'code' => 'KE-01',
            'name' => 'Kệ sắt cũ',
        ])
        ->call('create')
        ->assertHasFormErrors(['category_id', 'code' => 'unique']);

    expect(Product::count())->toBe(1);
});

it('stores several images and follows the order they are dragged into', function () {
    Storage::fake('public');
    $this->actingAs(superAdmin());

    Livewire::test(CreateProduct::class)
        ->fillForm([
            'category_id' => Category::factory()->create()->getKey(),
            'code' => 'KE-01',
            'name' => 'Kệ sắt cũ',
            'images' => [UploadedFile::fake()->image('front.jpg'), UploadedFile::fake()->image('side.jpg')],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $product = Product::sole();
    [$front, $side] = $product->getMedia('images')->all();
    expect($front->disk)->toBe('public');
    Storage::disk('public')->assertExists($front->getPathRelativeToRoot('thumb'));

    Livewire::test(EditProduct::class, ['record' => $product->getKey()])
        ->call('callSchemaComponentMethod', 'form.images', 'reorderUploadedFiles', ['fileKeys' => [$side->uuid, $front->uuid]])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($product->refresh()->getFirstMedia('images')?->uuid)->toBe($side->uuid);
});

it('can delete a draft', function () {
    $this->actingAs(superAdmin());
    $product = Product::factory()->create();

    Livewire::test(EditProduct::class, ['record' => $product->getKey()])
        ->assertActionHidden('hide')
        ->callAction(DeleteAction::class);

    $this->assertModelMissing($product);
});

it('never offers to delete a product visitors have seen', function (PublishStatus $status) {
    $admin = superAdmin();
    $this->actingAs($admin);
    $product = Product::factory()->published()->create(['status' => $status]);

    Livewire::test(EditProduct::class, ['record' => $product->getKey()])
        ->assertActionHidden(DeleteAction::class);

    expect($admin->can('delete', $product))->toBeFalse();
})->with([PublishStatus::Published, PublishStatus::Hidden]);

it('suggests where to send visitors of a hidden product', function (bool $categoryIsVisible, string $path) {
    $this->actingAs(superAdmin());
    $category = Category::factory()->create(['slug' => 'ke-sat', 'is_visible' => $categoryIsVisible]);
    $product = Product::factory()->published()->for($category)->create();

    Livewire::test(EditProduct::class, ['record' => $product->getKey()])
        ->mountAction('hide')
        ->assertSchemaStateSet(['redirect_to' => $path]);
})->with([
    'its category' => [true, '/danh-muc/ke-sat'],
    'the product list when the category is hidden' => [false, '/san-pham'],
]);

it('hides a product and redirects its address until it is published again', function () {
    $this->actingAs(superAdmin());
    $other = Product::factory()->published()->create(['slug' => 'ke-moi']);
    $product = Product::factory()->published()->create(['slug' => 'ke-cu']);

    $page = Livewire::test(EditProduct::class, ['record' => $product->getKey()])
        ->callAction('hide', data: ['redirect_to' => '/san-pham/ke-moi'])
        ->assertHasNoFormErrors()
        ->assertSchemaStateSet(['status' => PublishStatus::Hidden])
        // Saving the form afterwards must not publish the product again.
        ->call('save');

    expect($product->refresh()->status)->toBe(PublishStatus::Hidden)
        ->and(Redirect::sole()->only(['from_path', 'to_path']))->toBe(['from_path' => '/san-pham/ke-cu', 'to_path' => '/san-pham/ke-moi']);

    $page->fillForm(['status' => PublishStatus::Published])->call('save');

    expect(Redirect::count())->toBe(0);
});

it('hides a product without a redirect when no target is chosen', function () {
    $this->actingAs(superAdmin());
    $product = Product::factory()->published()->create();

    Livewire::test(EditProduct::class, ['record' => $product->getKey()])
        ->callAction('hide', data: ['redirect_to' => null])
        ->assertHasNoFormErrors();

    expect($product->refresh()->status)->toBe(PublishStatus::Hidden)
        ->and(Redirect::count())->toBe(0);
});

it('searches by name and code', function () {
    $this->actingAs(superAdmin());
    $shelf = Product::factory()->create(['name' => 'Kệ sắt', 'code' => 'KE-01']);
    $table = Product::factory()->create(['name' => 'Bàn gỗ', 'code' => 'BAN-02']);

    Livewire::test(ListProducts::class)
        ->searchTable('Kệ sắt')
        ->assertCanSeeTableRecords([$shelf])
        ->assertCanNotSeeTableRecords([$table])
        ->searchTable('BAN-02')
        ->assertCanSeeTableRecords([$table])
        ->assertCanNotSeeTableRecords([$shelf]);
});

it('filters by category and status', function () {
    $this->actingAs(superAdmin());
    $published = Product::factory()->published()->create();
    $draft = Product::factory()->create();

    Livewire::test(ListProducts::class)
        ->filterTable('category_id', $published->category_id)
        ->assertCanSeeTableRecords([$published])
        ->assertCanNotSeeTableRecords([$draft])
        ->resetTableFilters()
        ->filterTable('status', PublishStatus::Draft->value)
        ->assertCanSeeTableRecords([$draft])
        ->assertCanNotSeeTableRecords([$published]);
});
