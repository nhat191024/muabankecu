<?php

use App\Models\User;
use Database\Seeders\ShieldSeeder;
use Illuminate\Support\Facades\Auth;

it('creates a super admin who can sign in', function () {
    $this->seed(ShieldSeeder::class);

    $this->artisan('app:create-admin')
        ->expectsQuestion('Họ tên', 'Chủ cửa hàng')
        ->expectsQuestion('Email', 'owner@example.com')
        ->expectsQuestion('Mật khẩu', 'a-long-password')
        ->assertSuccessful();

    expect(Auth::attempt(['email' => 'owner@example.com', 'password' => 'a-long-password']))->toBeTrue()
        ->and(User::sole()->isSuperAdmin())->toBeTrue();
});

it('creates nothing when the input is invalid', function (string $email, string $password) {
    User::factory()->create(['email' => 'taken@example.com']);

    $this->artisan('app:create-admin')
        ->expectsQuestion('Họ tên', 'Chủ cửa hàng')
        ->expectsQuestion('Email', $email)
        ->expectsQuestion('Mật khẩu', $password)
        ->assertFailed();

    $this->assertDatabaseCount('users', 1);
})->with([
    'email already used' => ['taken@example.com', 'a-long-password'],
    'malformed email' => ['owner', 'a-long-password'],
    'short password' => ['owner@example.com', 'short'],
]);
