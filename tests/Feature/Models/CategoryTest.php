<?php

use App\Exceptions\CategoryInUseException;
use App\Models\Category;
use App\Models\Post;
use App\Models\Product;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

it('links a category to its parent and children', function () {
    $parent = Category::factory()->create();
    $child = Category::factory()->for($parent, 'parent')->create();

    expect($child->parent->is($parent))->toBeTrue()
        ->and($parent->children->modelKeys())->toBe([$child->id]);
});

it('allows a slug to be reused only across category types', function () {
    Category::factory()->create(['slug' => 'ke-sat']);
    Category::factory()->post()->create(['slug' => 'ke-sat']);

    expect(fn () => Category::factory()->create(['slug' => 'ke-sat']))
        ->toThrow(UniqueConstraintViolationException::class);
});

it('keeps the category and its image when deletion is rejected', function (Closure $use) {
    Storage::fake('public');
    $category = Category::factory()->create();
    $image = $category->addMedia(UploadedFile::fake()->image('og.jpg'))->toMediaCollection('og');
    $use($category);

    expect(fn () => $category->delete())->toThrow(CategoryInUseException::class);

    $this->assertModelExists($category);
    $this->assertModelExists($image);
    Storage::disk('public')->assertExists($image->getPathRelativeToRoot());
})->with([
    'a child category' => fn (Category $category) => Category::factory()->for($category, 'parent')->create(),
    'a product' => fn (Category $category) => Product::factory()->for($category)->create(),
    'a post' => fn (Category $category) => Post::factory()->for($category)->create(),
]);

it('deletes an unused category together with its image', function () {
    Storage::fake('public');
    $category = Category::factory()->create();
    $image = $category->addMedia(UploadedFile::fake()->image('og.jpg'))->toMediaCollection('og');
    $path = $image->getPathRelativeToRoot();

    $category->delete();

    $this->assertModelMissing($category);
    $this->assertModelMissing($image);
    Storage::disk('public')->assertMissing($path);
});

it('builds the product category tree without hidden branches, in a single query', function () {
    $root = Category::factory()->create(['name' => 'Root', 'sort_order' => 2]);
    Category::factory()->create(['name' => 'First root', 'sort_order' => 1]);
    $child = Category::factory()->for($root, 'parent')->create(['name' => 'Child']);
    Category::factory()->for($child, 'parent')->create(['name' => 'Grandchild']);
    $hidden = Category::factory()->for($root, 'parent')->create(['is_visible' => false]);
    Category::factory()->for($hidden, 'parent')->create();
    Category::factory()->post()->create();

    DB::enableQueryLog();
    $tree = Category::visibleProductTree();

    expect($tree->pluck('name')->all())->toBe(['First root', 'Root'])
        ->and($tree->last()->children->pluck('name')->all())->toBe(['Child'])
        ->and($tree->last()->children->first()->children->pluck('name')->all())->toBe(['Grandchild'])
        ->and(DB::getQueryLog())->toHaveCount(1);
});

it('finds a visible category with its parents and visible branch in a single query', function () {
    $root = Category::factory()->create();
    $middle = Category::factory()->for($root, 'parent')->create(['slug' => 'giua']);
    $leaf = Category::factory()->for($middle, 'parent')->create();
    $hidden = Category::factory()->for($middle, 'parent')->create(['is_visible' => false]);
    Category::factory()->for($hidden, 'parent')->create();

    DB::enableQueryLog();
    $found = Category::findVisibleBySlug('giua');

    expect($found->is($middle))->toBeTrue()
        ->and(array_column($found->ancestors(), 'id'))->toBe([$root->id])
        ->and($found->branchIds())->toBe([$middle->id, $leaf->id])
        ->and(DB::getQueryLog())->toHaveCount(1);
});

it('does not find a category that is hidden, under a hidden one or for posts', function () {
    $hidden = Category::factory()->create(['slug' => 'an', 'is_visible' => false]);
    Category::factory()->for($hidden, 'parent')->create(['slug' => 'con-cua-an']);
    Category::factory()->post()->create(['slug' => 'bai-viet']);

    expect(Category::findVisibleBySlug('an'))->toBeNull()
        ->and(Category::findVisibleBySlug('con-cua-an'))->toBeNull()
        ->and(Category::findVisibleBySlug('bai-viet'))->toBeNull();
});

it('cuts the trail to a category at the first hidden one', function () {
    $root = Category::factory()->create();
    $hidden = Category::factory()->for($root, 'parent')->create(['is_visible' => false]);
    $leaf = Category::factory()->for($hidden, 'parent')->create();

    expect(array_column(Category::visibleTrailTo($leaf->id), 'id'))->toBe([$root->id]);
});
