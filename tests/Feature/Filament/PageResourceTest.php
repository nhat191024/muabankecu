<?php

use App\Enums\PageType;
use App\Enums\PublishStatus;
use App\Filament\Resources\Pages\PageResource;
use App\Filament\Resources\Pages\Pages\CreatePage;
use App\Filament\Resources\Pages\Pages\EditPage;
use App\Filament\Resources\Pages\Pages\ListPages;
use App\Models\Page;
use App\Models\Redirect;
use Filament\Actions\DeleteAction;
use Livewire\Livewire;

function systemPage(): Page
{
    return Page::factory()->published()->create(['type' => PageType::System, 'slug' => 'lien-he', 'title' => 'Liên hệ']);
}

it('keeps accounts without permission out', function () {
    $this->actingAs(userWithPermissions())
        ->get(PageResource::getUrl('index'))
        ->assertForbidden();
});

it('lets a role that may view pages open the list but not create one', function () {
    $this->actingAs(userWithPermissions('ViewAny:Page'));

    $this->get(PageResource::getUrl('index'))->assertOk();
    $this->get(PageResource::getUrl('create'))->assertForbidden();
});

it('creates a static page with its content', function () {
    $this->actingAs(superAdmin());

    Livewire::test(CreatePage::class)
        ->fillForm(['title' => 'Giới thiệu', 'content' => '<h2>Về chúng tôi</h2><p>Chuyên kệ cũ</p>'])
        ->call('create')
        ->assertHasNoFormErrors();

    $page = Page::sole();
    expect($page->type)->toBe(PageType::Static)
        ->and($page->slug)->toBe('gioi-thieu')
        ->and($page->content)->toContain('<h2>Về chúng tôi</h2>')
        ->toContain('Chuyên kệ cũ');
});

it('requires a place for an area page', function () {
    $this->actingAs(superAdmin());

    Livewire::test(CreatePage::class)
        ->fillForm(['type' => PageType::Area->value, 'title' => 'Mua kệ cũ'])
        ->call('create')
        ->assertHasFormErrors(['area_name' => 'required']);
});

it('forgets the place when an area page becomes a static page', function () {
    $this->actingAs(superAdmin());
    $page = Page::factory()->area()->create();

    Livewire::test(EditPage::class, ['record' => $page->getKey()])
        ->fillForm(['type' => PageType::Static->value])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($page->refresh()->type)->toBe(PageType::Static)
        ->and($page->area_name)->toBeNull();
});

it('rejects a slug that cannot be used', function (string $slug, string $rule) {
    $this->actingAs(superAdmin());
    Page::factory()->create(['slug' => 'da-co']);

    Livewire::test(CreatePage::class)
        ->fillForm(['title' => 'Trang mới'])
        ->fillForm(['slug' => $slug])
        ->call('create')
        ->assertHasFormErrors(['slug' => $rule]);

    expect(Page::count())->toBe(1);
})->with([
    'used by another page' => ['da-co', 'unique'],
    'used by the site' => ['san-pham', 'not_in'],
]);

it('does not let anyone create a system page', function () {
    $this->actingAs(superAdmin());

    Livewire::test(CreatePage::class)
        ->fillForm(['type' => PageType::System->value, 'title' => 'Trang giả'])
        ->call('create')
        ->assertHasFormErrors(['type']);

    expect(Page::count())->toBe(0);
});

it('lets the text of a system page change but not its address, type or status', function () {
    $this->actingAs(superAdmin());
    $page = systemPage();

    Livewire::test(EditPage::class, ['record' => $page->getKey()])
        ->assertFormFieldIsDisabled('slug')
        ->assertFormFieldIsDisabled('type')
        ->assertFormFieldIsDisabled('status')
        ->assertFormFieldIsHidden('area_name')
        ->fillForm([
            'title' => 'Liên hệ với chúng tôi',
            'content' => '<p>Gọi trước khi đến.</p>',
            'meta_title' => 'Liên hệ mua kệ',
            'slug' => 'khac',
            'status' => PublishStatus::Draft,
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $page->refresh();
    expect($page->title)->toBe('Liên hệ với chúng tôi')
        ->and($page->content)->toContain('Gọi trước khi đến.')
        ->and($page->meta_title)->toBe('Liên hệ mua kệ')
        ->and($page->slug)->toBe('lien-he')
        ->and($page->type)->toBe(PageType::System)
        ->and($page->status)->toBe(PublishStatus::Published);
});

it('never offers to delete a system page', function () {
    $admin = superAdmin();
    $this->actingAs($admin);
    $page = systemPage();

    Livewire::test(EditPage::class, ['record' => $page->getKey()])
        ->assertActionHidden(DeleteAction::class);

    expect($admin->can('delete', $page))->toBeFalse();
});

it('redirects the address of a deleted published page to the home page', function () {
    $this->actingAs(superAdmin());
    $page = Page::factory()->published()->create(['slug' => 'trang-cu']);

    Livewire::test(EditPage::class, ['record' => $page->getKey()])
        ->callAction(DeleteAction::class);

    $this->assertModelMissing($page);
    expect(Redirect::sole()->only(['from_path', 'to_path']))->toBe(['from_path' => '/trang-cu', 'to_path' => '/']);
});

it('searches by title and filters by type and status', function () {
    $this->actingAs(superAdmin());
    $system = systemPage();
    $draft = Page::factory()->create(['title' => 'Chính sách bảo mật']);

    Livewire::test(ListPages::class)
        ->assertCanSeeTableRecords([$system, $draft])
        ->searchTable('Chính sách')
        ->assertCanSeeTableRecords([$draft])
        ->assertCanNotSeeTableRecords([$system])
        ->searchTable('')
        ->filterTable('type', PageType::System->value)
        ->assertCanSeeTableRecords([$system])
        ->assertCanNotSeeTableRecords([$draft])
        ->resetTableFilters()
        ->filterTable('status', PublishStatus::Draft->value)
        ->assertCanSeeTableRecords([$draft])
        ->assertCanNotSeeTableRecords([$system]);
});
