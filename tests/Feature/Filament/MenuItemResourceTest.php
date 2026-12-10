<?php

use App\Enums\MenuLocation;
use App\Filament\Resources\MenuItems\MenuItemResource;
use App\Filament\Resources\MenuItems\Pages\CreateMenuItem;
use App\Filament\Resources\MenuItems\Pages\EditMenuItem;
use App\Filament\Resources\MenuItems\Pages\ListMenuItems;
use App\Models\MenuItem;
use Filament\Actions\DeleteAction;
use Livewire\Livewire;

it('keeps accounts without permission out', function () {
    $this->actingAs(userWithPermissions())
        ->get(MenuItemResource::getUrl('index'))
        ->assertForbidden();
});

it('creates a child item at the end of its menu', function () {
    $this->actingAs(superAdmin());
    $parent = MenuItem::factory()->create(['sort_order' => 3]);
    MenuItem::factory()->footer()->create(['sort_order' => 9]);

    Livewire::test(CreateMenuItem::class)
        ->fillForm(['parent_id' => $parent->getKey(), 'label' => 'Kệ sắt', 'url' => '/danh-muc/ke-sat'])
        ->call('create')
        ->assertHasNoFormErrors();

    $item = MenuItem::where('label', 'Kệ sắt')->sole();
    expect($item->parent_id)->toBe($parent->getKey())
        ->and($item->location)->toBe(MenuLocation::Main)
        ->and($item->sort_order)->toBe(4);
});

it('requires a safe link', function () {
    $this->actingAs(superAdmin());

    Livewire::test(CreateMenuItem::class)
        ->fillForm(['label' => 'Xấu', 'url' => 'javascript:alert(1)'])
        ->call('create')
        ->assertHasFormErrors(['url']);
});

it('rejects a parent from the other menu or one that is itself a child', function (string $choice) {
    $this->actingAs(superAdmin());
    $footer = MenuItem::factory()->footer()->create();
    $child = MenuItem::factory()->for(MenuItem::factory(), 'parent')->create();

    Livewire::test(CreateMenuItem::class)
        ->fillForm(['parent_id' => ['footer' => $footer, 'child' => $child][$choice]->getKey(), 'label' => 'Mục', 'url' => '/'])
        ->call('create')
        ->assertHasFormErrors(['parent_id']);
})->with(['footer', 'child']);

it('rejects an item as its own parent', function () {
    $this->actingAs(superAdmin());
    $item = MenuItem::factory()->create();

    Livewire::test(EditMenuItem::class, ['record' => $item->getKey()])
        ->assertFormFieldIsDisabled('location')
        ->fillForm(['parent_id' => $item->getKey()])
        ->call('save')
        ->assertHasFormErrors(['parent_id']);
});

it('does not give a parent to an item that has children', function () {
    $this->actingAs(superAdmin());
    $other = MenuItem::factory()->create();
    $parent = MenuItem::factory()->create();
    MenuItem::factory()->for($parent, 'parent')->create();

    Livewire::test(EditMenuItem::class, ['record' => $parent->getKey()])
        ->assertFormFieldIsDisabled('parent_id')
        ->fillForm(['parent_id' => $other->getKey()])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($parent->refresh()->parent_id)->toBeNull();
});

it('clears the parent when the menu changes', function () {
    $this->actingAs(superAdmin());
    $parent = MenuItem::factory()->create();

    Livewire::test(CreateMenuItem::class)
        ->fillForm(['parent_id' => $parent->getKey()])
        ->fillForm(['location' => MenuLocation::Footer])
        ->assertSchemaStateSet(['parent_id' => null]);
});

it('lists one menu at a time', function () {
    $this->actingAs(superAdmin());
    $main = MenuItem::factory()->create();
    $footer = MenuItem::factory()->footer()->create();

    Livewire::test(ListMenuItems::class)
        ->assertCanSeeTableRecords([$main])
        ->assertCanNotSeeTableRecords([$footer])
        ->set('activeTab', MenuLocation::Footer->value)
        ->assertCanSeeTableRecords([$footer])
        ->assertCanNotSeeTableRecords([$main]);
});

it('deletes the children with their parent', function () {
    $this->actingAs(superAdmin());
    $parent = MenuItem::factory()->create();
    $child = MenuItem::factory()->for($parent, 'parent')->create();

    Livewire::test(EditMenuItem::class, ['record' => $parent->getKey()])
        ->callAction(DeleteAction::class);

    $this->assertModelMissing($parent);
    $this->assertModelMissing($child);
});
