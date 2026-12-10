<?php

use App\Models\Setting;

it('finds and updates a setting by its key', function () {
    Setting::factory()->create(['setting_key' => 'hotline', 'setting_value' => null]);

    Setting::findOrFail('hotline')->update(['setting_value' => '0900000000']);

    expect(Setting::findOrFail('hotline')->setting_value)->toBe('0900000000');
});
