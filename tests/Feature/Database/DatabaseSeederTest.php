<?php

use App\Models\Page;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

it('seeds the initial data once and keeps edited values', function () {
    $this->seed(DatabaseSeeder::class);
    Setting::findOrFail('hotline')->update(['setting_value' => '0900000000']);

    $this->seed(DatabaseSeeder::class);

    expect(Page::orderBy('id')->pluck('slug')->all())->toBe(['home', 'san-pham', 'tin-tuc', 'lien-he'])
        ->and(Setting::count())->toBe(9)
        ->and(Setting::findOrFail('hotline')->setting_value)->toBe('0900000000');
});

it('does not create the default test account outside local', function () {
    $this->seed(DatabaseSeeder::class);

    $this->assertDatabaseEmpty('users');
});

it('gives the super admin role every permission', function () {
    $this->seed(DatabaseSeeder::class);

    $role = Role::findByName('super_admin');

    expect($role->permissions()->count())->toBe(Permission::count())
        ->toBeGreaterThan(0);
});

it('makes the local test account a super admin even when it already exists', function () {
    app()->detectEnvironment(fn () => 'local');
    $user = User::factory()->create(['email' => 'test@example.com']);

    $this->seed(DatabaseSeeder::class);

    expect($user->fresh()->isSuperAdmin())->toBeTrue();
});
