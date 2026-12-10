<?php

use App\Enums\MenuLocation;
use App\Models\MenuItem;
use Illuminate\Support\Facades\DB;

it('deletes child items together with their parent', function () {
    $parent = MenuItem::factory()->create();
    $child = MenuItem::factory()->for($parent, 'parent')->create();

    $parent->delete();

    $this->assertModelMissing($child);
});

it('builds one menu from its visible items in order, in a single query', function () {
    $second = MenuItem::factory()->create(['label' => 'Second', 'sort_order' => 2]);
    $first = MenuItem::factory()->create(['label' => 'First', 'sort_order' => 1]);
    MenuItem::factory()->for($second, 'parent')->create(['label' => 'Later child', 'sort_order' => 2]);
    MenuItem::factory()->for($second, 'parent')->create(['label' => 'Early child', 'sort_order' => 1]);
    MenuItem::factory()->for($first, 'parent')->create(['is_visible' => false]);
    $hidden = MenuItem::factory()->create(['is_visible' => false]);
    MenuItem::factory()->for($hidden, 'parent')->create();
    MenuItem::factory()->footer()->create();

    DB::enableQueryLog();
    $tree = MenuItem::tree(MenuLocation::Main);
    $shape = $tree->mapWithKeys(fn (MenuItem $item): array => [$item->label => $item->children->pluck('label')->all()])->all();

    expect($shape)->toBe(['First' => [], 'Second' => ['Early child', 'Later child']])
        ->and(DB::getQueryLog())->toHaveCount(1);
});
