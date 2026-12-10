<?php

use App\Enums\CategoryType;
use App\Filament\Resources\Categories\CategoryResource;
use App\Filament\Resources\Categories\Pages\CreateCategory;
use App\Filament\Resources\Categories\Pages\EditCategory;
use App\Filament\Resources\Categories\Pages\ListCategories;
use App\Models\Category;
use App\Models\Post;
use App\Models\Product;
use Filament\Actions\DeleteAction;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

it('keeps accounts without permission out', function () {
    $this->actingAs(userWithPermissions())
        ->get(CategoryResource::getUrl('index'))
        ->assertForbidden();
});

it('lets a role that may view categories open the list but not create one', function () {
    $this->actingAs(userWithPermissions('ViewAny:Category'));

    $this->get(CategoryResource::getUrl('index'))->assertOk();
    $this->get(CategoryResource::getUrl('create'))->assertForbidden();
});

it('lists one type of category at a time', function () {
    $this->actingAs(superAdmin());
    $productCategory = Category::factory()->create();
    $postCategory = Category::factory()->post()->create();

    Livewire::test(ListCategories::class)
        ->assertCanSeeTableRecords([$productCategory])
        ->assertCanNotSeeTableRecords([$postCategory])
        ->set('activeTab', CategoryType::Post->value)
        ->assertCanSeeTableRecords([$postCategory])
        ->assertCanNotSeeTableRecords([$productCategory]);
});

it('saves the order the categories are dragged into', function () {
    $this->actingAs(superAdmin());
    [$first, $second] = Category::factory()->count(2)->create()->all();

    Livewire::test(ListCategories::class)->call('reorderTable', [$second->getKey(), $first->getKey()]);

    expect($second->refresh()->sort_order)->toBeLessThan($first->refresh()->sort_order);
});

it('does not let a role without the reorder permission change the order', function () {
    $this->actingAs(userWithPermissions('ViewAny:Category'));
    [$first, $second] = Category::factory()->count(2)->create()->all();

    Livewire::test(ListCategories::class)->call('reorderTable', [$second->getKey(), $first->getKey()]);

    expect($first->refresh()->sort_order)->toBe(0)
        ->and($second->refresh()->sort_order)->toBe(0);
});

it('creates a category under a parent', function () {
    $this->actingAs(superAdmin());
    $parent = Category::factory()->create();

    Livewire::test(CreateCategory::class)
        ->fillForm(['parent_id' => $parent->getKey(), 'name' => 'Kệ sắt'])
        ->call('create')
        ->assertHasNoFormErrors();

    $category = Category::where('slug', 'ke-sat')->sole();
    expect($category->parent_id)->toBe($parent->getKey())
        ->and($category->type)->toBe(CategoryType::Product)
        ->and($category->is_visible)->toBeTrue();
});

it('rejects a parent of the other type', function () {
    $this->actingAs(superAdmin());
    $postCategory = Category::factory()->post()->create();

    Livewire::test(CreateCategory::class)
        ->fillForm(['parent_id' => $postCategory->getKey(), 'name' => 'Kệ sắt'])
        ->call('create')
        ->assertHasFormErrors(['parent_id']);
});

it('clears the parent when the type changes', function () {
    $this->actingAs(superAdmin());
    $parent = Category::factory()->create();

    Livewire::test(CreateCategory::class)
        ->fillForm(['parent_id' => $parent->getKey()])
        ->fillForm(['type' => CategoryType::Post])
        ->assertSchemaStateSet(['parent_id' => null]);
});

it('rejects the category itself or one below it as the parent', function (string $choice) {
    $this->actingAs(superAdmin());
    $category = Category::factory()->create();
    $child = Category::factory()->for($category, 'parent')->create();
    $grandchild = Category::factory()->for($child, 'parent')->create();
    $parentId = ['itself' => $category, 'child' => $child, 'grandchild' => $grandchild][$choice]->getKey();

    Livewire::test(EditCategory::class, ['record' => $category->getKey()])
        ->assertFormFieldIsDisabled('type')
        ->fillForm(['parent_id' => $parentId])
        ->call('save')
        ->assertHasFormErrors(['parent_id']);

    expect($category->refresh()->parent_id)->toBeNull();
})->with(['itself', 'child', 'grandchild']);

it('rejects a slug another category of the same type uses', function () {
    $this->actingAs(superAdmin());
    Category::factory()->create(['slug' => 'da-co']);
    $other = Category::factory()->create();

    Livewire::test(CreateCategory::class)
        ->fillForm(['name' => 'Đã có'])
        ->call('create')
        ->assertHasFormErrors(['slug' => 'unique']);

    Livewire::test(EditCategory::class, ['record' => $other->getKey()])
        ->fillForm(['slug' => 'da-co'])
        ->call('save')
        ->assertHasFormErrors(['slug' => 'unique']);
});

it('allows the same slug for the other type', function () {
    $this->actingAs(superAdmin());
    Category::factory()->create(['slug' => 'da-co']);

    Livewire::test(CreateCategory::class)
        ->fillForm(['type' => CategoryType::Post, 'name' => 'Đã có'])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Category::where('slug', 'da-co')->count())->toBe(2);
});

it('rejects a name longer than its column', function () {
    $this->actingAs(superAdmin());

    Livewire::test(CreateCategory::class)
        ->fillForm(['name' => str_repeat('a', 151)])
        ->call('create')
        ->assertHasFormErrors(['name' => 'max']);
});

it('deletes an empty category', function () {
    $this->actingAs(superAdmin());
    $category = Category::factory()->create();

    Livewire::test(EditCategory::class, ['record' => $category->getKey()])
        ->callAction(DeleteAction::class);

    $this->assertModelMissing($category);
});

it('explains why a category in use cannot be deleted and keeps its image', function (Closure $use) {
    Storage::fake('public');
    $this->actingAs(superAdmin());
    $category = Category::factory()->create();
    $media = $category->addMedia(UploadedFile::fake()->image('og.jpg'))->toMediaCollection('og');
    $use($category);

    Livewire::test(EditCategory::class, ['record' => $category->getKey()])
        ->callAction(DeleteAction::class)
        ->assertNotified('Không thể xóa danh mục');

    $this->assertModelExists($category);
    $this->assertModelExists($media);
    Storage::disk('public')->assertExists($media->getPathRelativeToRoot());
})->with([
    'a child category' => [fn (Category $category) => Category::factory()->for($category, 'parent')->create()],
    'a product' => [fn (Category $category) => Product::factory()->for($category)->create()],
    'a post' => [fn (Category $category) => Post::factory()->for($category)->create()],
]);

it('rejects an order number outside the range', function (int $sortOrder) {
    $this->actingAs(superAdmin());

    Livewire::test(CreateCategory::class)
        ->fillForm(['name' => 'Kệ sắt', 'sort_order' => $sortOrder])
        ->call('create')
        ->assertHasFormErrors(['sort_order']);
})->with([-1, 1_000_001]);
