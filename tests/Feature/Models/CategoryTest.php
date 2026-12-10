<?php

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;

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

it('rejects deleting a category that still has products', function () {
    $product = Product::factory()->create();

    expect(fn () => $product->category->delete())->toThrow(QueryException::class);
});
