<?php

use App\Models\Page;
use App\Models\Setting;
use Database\Seeders\DatabaseSeeder;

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
