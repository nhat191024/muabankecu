<?php

use App\Filament\Pages\ManageSettings;
use App\Filament\Resources\Banners\BannerResource;
use App\Filament\Resources\Categories\CategoryResource;
use App\Filament\Resources\ContactMessages\ContactMessageResource;
use App\Filament\Resources\MenuItems\MenuItemResource;
use App\Filament\Resources\Pages\PageResource;
use App\Filament\Resources\Posts\PostResource;
use App\Filament\Resources\Products\ProductResource;
use App\Filament\Resources\Redirects\RedirectResource;
use App\Filament\Resources\Users\UserResource;
use BezhanSalleh\FilamentShield\Resources\Roles\RoleResource;

dataset('admin screens', [
    'categories' => fn () => CategoryResource::getUrl(),
    'products' => fn () => ProductResource::getUrl(),
    'posts' => fn () => PostResource::getUrl(),
    'pages' => fn () => PageResource::getUrl(),
    'banners' => fn () => BannerResource::getUrl(),
    'menu items' => fn () => MenuItemResource::getUrl(),
    'contact messages' => fn () => ContactMessageResource::getUrl(),
    'redirects' => fn () => RedirectResource::getUrl(),
    'users' => fn () => UserResource::getUrl(),
    'roles' => fn () => RoleResource::getUrl(),
    'settings' => fn () => ManageSettings::getUrl(),
]);

it('opens for a super admin', function (string $url) {
    $this->actingAs(superAdmin())->get($url)->assertOk();
})->with('admin screens');

it('is closed to a role without permissions', function (string $url) {
    $this->actingAs(userWithPermissions())->get($url)->assertForbidden();
})->with('admin screens');

it('does not capitalise every word of a Vietnamese label', function () {
    $this->actingAs(superAdmin())
        ->get(ProductResource::getUrl())
        ->assertSee('Tạo mới sản phẩm')
        ->assertDontSee('Tạo mới Sản Phẩm')
        ->assertDontSee('Chuyển Hướng');
});
