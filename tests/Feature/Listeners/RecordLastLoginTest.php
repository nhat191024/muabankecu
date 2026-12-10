<?php

use Filament\Auth\Pages\Login;
use Livewire\Livewire;

it('records the time of a successful login', function () {
    $user = superAdmin();
    $this->freezeSecond();

    Livewire::test(Login::class)
        ->fillForm(['email' => $user->email, 'password' => 'password'])
        ->call('authenticate')
        ->assertHasNoFormErrors();

    $this->assertAuthenticatedAs($user);
    expect($user->refresh()->last_login_at?->equalTo(now()))->toBeTrue();
});

it('does not record a rejected login', function (bool $isActive, string $password) {
    $user = superAdmin();
    $user->update(['is_active' => $isActive]);

    Livewire::test(Login::class)
        ->fillForm(['email' => $user->email, 'password' => $password])
        ->call('authenticate')
        ->assertHasFormErrors(['email']);

    $this->assertGuest();
    expect($user->refresh()->last_login_at)->toBeNull();
})->with([
    'wrong password' => [true, 'wrong-password'],
    'disabled account' => [false, 'password'],
]);
