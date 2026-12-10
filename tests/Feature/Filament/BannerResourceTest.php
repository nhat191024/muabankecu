<?php

use App\Filament\Resources\Banners\BannerResource;
use App\Filament\Resources\Banners\Pages\CreateBanner;
use App\Filament\Resources\Banners\Pages\EditBanner;
use App\Filament\Resources\Banners\Pages\ListBanners;
use App\Models\Banner;
use Filament\Actions\DeleteAction;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

it('keeps accounts without permission out', function () {
    $this->actingAs(userWithPermissions())
        ->get(BannerResource::getUrl('index'))
        ->assertForbidden();
});

it('requires an image', function () {
    $this->actingAs(superAdmin());

    Livewire::test(CreateBanner::class)
        ->fillForm(['title' => 'Khuyến mãi'])
        ->call('create')
        ->assertHasFormErrors(['image' => 'required']);
});

it('puts a new banner last and stores its image on the public disk', function () {
    Storage::fake('public');
    $this->actingAs(superAdmin());
    Banner::factory()->create(['sort_order' => 5]);

    Livewire::test(CreateBanner::class)
        ->fillForm(['image' => [UploadedFile::fake()->image('banner.jpg')], 'title' => 'Khuyến mãi', 'link_url' => '/san-pham'])
        ->call('create')
        ->assertHasNoFormErrors();

    $banner = Banner::where('title', 'Khuyến mãi')->sole();
    $image = $banner->getFirstMedia('image');
    expect($banner->sort_order)->toBe(6)
        ->and($banner->is_visible)->toBeTrue()
        ->and($image?->disk)->toBe('public');
    Storage::disk('public')->assertExists($image->getPathRelativeToRoot('thumb'));
});

it('accepts links to this site and to web addresses', function (string $link) {
    Storage::fake('public');
    $this->actingAs(superAdmin());

    Livewire::test(CreateBanner::class)
        ->fillForm(['image' => [UploadedFile::fake()->image('banner.jpg')], 'link_url' => $link])
        ->call('create')
        ->assertHasNoFormErrors();
})->with(['/', '/san-pham/ke-sat?mau=do', 'https://zalo.me/0912345678', 'http://example.com']);

it('rejects any other kind of link', function (string $link) {
    $this->actingAs(superAdmin());

    Livewire::test(CreateBanner::class)
        ->fillForm(['link_url' => $link])
        ->call('create')
        ->assertHasFormErrors(['link_url']);
})->with([
    'script' => 'javascript:alert(1)',
    'data' => 'data:text/html,x',
    'another host without a scheme' => '//evil.example',
    'another host through a backslash' => '/\\evil.example',
    'a relative path' => 'san-pham',
    'a space' => '/san pham',
    'a scheme without a host' => 'https://',
    'too long' => '/'.str_repeat('a', 255),
]);

it('saves the order the banners are dragged into', function () {
    $this->actingAs(superAdmin());
    [$first, $second] = Banner::factory()->count(2)->create()->all();

    Livewire::test(ListBanners::class)->call('reorderTable', [$second->getKey(), $first->getKey()]);

    expect($second->refresh()->sort_order)->toBeLessThan($first->refresh()->sort_order);
});

it('removes the image file with the banner', function () {
    Storage::fake('public');
    $this->actingAs(superAdmin());
    $banner = Banner::factory()->create();
    $image = $banner->addMedia(UploadedFile::fake()->image('banner.jpg'))->toMediaCollection('image');
    $path = $image->getPathRelativeToRoot();

    Livewire::test(EditBanner::class, ['record' => $banner->getKey()])
        ->callAction(DeleteAction::class);

    $this->assertModelMissing($banner);
    Storage::disk('public')->assertMissing($path);
});
