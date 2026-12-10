<?php

use App\Filament\Resources\Redirects\Pages\CreateRedirect;
use App\Filament\Resources\Redirects\Pages\EditRedirect;
use App\Filament\Resources\Redirects\RedirectResource;
use App\Models\Redirect;
use Livewire\Livewire;

it('keeps accounts without permission out', function () {
    $this->actingAs(userWithPermissions())
        ->get(RedirectResource::getUrl('index'))
        ->assertForbidden();
});

it('creates a redirect without trailing slashes', function () {
    $this->actingAs(superAdmin());

    Livewire::test(CreateRedirect::class)
        ->fillForm(['from_path' => '/ke-cu/', 'to_path' => '/san-pham/'])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Redirect::sole()->only(['from_path', 'to_path', 'status_code']))
        ->toBe(['from_path' => '/ke-cu', 'to_path' => '/san-pham', 'status_code' => 301]);
});

it('edits a redirect', function () {
    $this->actingAs(superAdmin());
    $redirect = Redirect::factory()->create(['from_path' => '/cu', 'to_path' => '/moi']);

    Livewire::test(EditRedirect::class, ['record' => $redirect->getKey()])
        ->fillForm(['to_path' => '/', 'status_code' => 302])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($redirect->refresh()->to_path)->toBe('/')
        ->and($redirect->status_code)->toBe(302);
});

it('rejects a redirect that cannot work', function (string $from, string $to, string $field) {
    $this->actingAs(superAdmin());
    Redirect::factory()->create(['from_path' => '/da-co', 'to_path' => '/dich']);

    Livewire::test(CreateRedirect::class)
        ->fillForm(['from_path' => $from, 'to_path' => $to])
        ->call('create')
        ->assertHasFormErrors([$field]);

    expect(Redirect::count())->toBe(1);
})->with([
    'from the home page' => ['/', '/san-pham', 'from_path'],
    'from the admin' => ['/admin/users', '/san-pham', 'from_path'],
    'from a path already redirected' => ['/da-co', '/san-pham', 'from_path'],
    'from a relative path' => ['cu', '/san-pham', 'from_path'],
    'from a path with a space' => ['/ke cu', '/san-pham', 'from_path'],
    'from a path too long' => ['/'.str_repeat('a', 190), '/san-pham', 'from_path'],
    'to another site' => ['/cu', 'https://evil.example', 'to_path'],
    'to another host without a scheme' => ['/cu', '//evil.example', 'to_path'],
    'to itself' => ['/cu', '/cu/', 'to_path'],
    'to a path that redirects again' => ['/cu', '/da-co', 'to_path'],
]);

it('points earlier redirects straight at the new target', function () {
    $this->actingAs(superAdmin());
    $first = Redirect::factory()->create(['from_path' => '/mot', 'to_path' => '/hai']);

    Livewire::test(CreateRedirect::class)
        ->fillForm(['from_path' => '/hai', 'to_path' => '/ba'])
        ->call('create')
        ->assertHasNoFormErrors();

    expect($first->refresh()->to_path)->toBe('/ba');

    $second = Redirect::where('from_path', '/hai')->sole();

    Livewire::test(EditRedirect::class, ['record' => $second->getKey()])
        ->fillForm(['to_path' => '/bon'])
        ->call('save')
        ->assertHasNoFormErrors();

    // The first row no longer passes through "/hai", so only a change of "/hai" itself moves rows.
    expect($second->refresh()->to_path)->toBe('/bon')
        ->and($first->refresh()->to_path)->toBe('/ba');
});
