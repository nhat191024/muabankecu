<?php

use App\Models\Setting;

it('finds and updates a setting by its key', function () {
    Setting::factory()->create(['setting_key' => 'hotline', 'setting_value' => null]);

    Setting::findOrFail('hotline')->update(['setting_value' => '0900000000']);

    expect(Setting::findOrFail('hotline')->setting_value)->toBe('0900000000');
});

it('falls back to the application name when the site has none', function () {
    config(['app.name' => 'Kệ Cũ']);
    Setting::factory()->create(['setting_key' => 'site_name', 'setting_value' => null]);

    expect(Setting::siteName())->toBe('Kệ Cũ');
});

it('builds the call and chat links from the stored numbers', function () {
    Setting::factory()->create(['setting_key' => 'hotline', 'setting_value' => '+84 (90) 123-45.67']);
    Setting::factory()->create(['setting_key' => 'zalo_phone', 'setting_value' => '0901234567']);

    expect(Setting::telUrl())->toBe('tel:+84901234567')
        ->and(Setting::zaloUrl())->toBe('https://zalo.me/0901234567');
});

it('has no call or chat link without a number', function () {
    expect(Setting::telUrl())->toBeNull()
        ->and(Setting::zaloUrl())->toBeNull();
});
