<?php

use App\Models\User;
use Illuminate\Support\Facades\Auth;

it('changes the password of the user given by email or id', function (string $attribute) {
    $user = User::factory()->create();

    $this->artisan('test:password', ['user' => (string) $user->{$attribute}, 'password' => 'a-new-password'])
        ->assertSuccessful();

    expect(Auth::attempt(['email' => $user->email, 'password' => 'a-new-password']))->toBeTrue();
})->with(['email', 'id']);

it('asks for the user and the password when they are not given', function () {
    $user = User::factory()->create(['name' => 'Chủ cửa hàng', 'email' => 'owner@example.com']);

    $this->artisan('test:password')
        ->expectsSearch('Chọn người dùng', $user->id, 'owner', [$user->id => 'Chủ cửa hàng <owner@example.com>'])
        ->expectsQuestion('Mật khẩu mới cho owner@example.com', 'a-new-password')
        ->assertSuccessful();

    expect(Auth::attempt(['email' => 'owner@example.com', 'password' => 'a-new-password']))->toBeTrue();
});

it('fails when no user matches', function () {
    $this->artisan('test:password', ['user' => 'nobody@example.com', 'password' => 'a-new-password'])
        ->assertFailed();
});

it('changes nothing in production', function () {
    $user = User::factory()->create();
    $this->app->detectEnvironment(fn (): string => 'production');

    $this->artisan('test:password', ['user' => $user->email, 'password' => 'a-new-password'])
        ->assertFailed();

    expect(Auth::attempt(['email' => $user->email, 'password' => 'a-new-password']))->toBeFalse();
});
