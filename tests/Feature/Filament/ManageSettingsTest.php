<?php

use App\Filament\Pages\ManageSettings;
use App\Models\Setting;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

it('keeps accounts without permission out', function () {
    $this->actingAs(userWithPermissions())
        ->get(ManageSettings::getUrl())
        ->assertForbidden();
});

it('saves the settings and serves the new values at once', function () {
    $this->actingAs(superAdmin());
    Setting::create(['setting_key' => 'site_name', 'setting_value' => 'Tên cũ']);
    expect(Setting::valueOf('site_name'))->toBe('Tên cũ');

    Livewire::test(ManageSettings::class)
        ->assertSchemaStateSet(['site_name' => 'Tên cũ'])
        ->fillForm([
            'site_name' => 'Mua Bán Kệ Cũ',
            'hotline' => '(028) 3812-3456',
            'zalo_phone' => '0912 345.678',
            'email' => 'hello@example.com',
            'address' => '12 Quốc lộ 1A',
            'google_maps_embed' => 'https://www.google.com/maps/embed?pb=!1m18',
            'ga_measurement_id' => 'G-ABC123',
            'gsc_verification' => 'abc_DEF-123',
            'notify_email' => 'sales@example.com',
        ])
        ->call('save')
        ->assertHasNoFormErrors()
        ->assertNotified('Đã lưu cấu hình');

    expect(Setting::valueOf('site_name'))->toBe('Mua Bán Kệ Cũ')
        ->and(Setting::valueOf('hotline'))->toBe('(028) 3812-3456')
        ->and(Setting::valueOf('zalo_phone'))->toBe('0912345678')
        ->and(Setting::valueOf('google_maps_embed'))->toBe('https://www.google.com/maps/embed?pb=!1m18')
        ->and(Setting::valueOf('notify_email'))->toBe('sales@example.com');
});

it('rejects a value in the wrong shape', function (string $field, string $value) {
    $this->actingAs(superAdmin());

    Livewire::test(ManageSettings::class)
        ->fillForm([$field => $value])
        ->call('save')
        ->assertHasFormErrors([$field]);

    expect(Setting::count())->toBe(0);
})->with([
    'a long site name' => ['site_name', str_repeat('a', 101)],
    'a hotline with letters' => ['hotline', 'gọi ngay'],
    'a short hotline' => ['hotline', '12345'],
    'a short Zalo number' => ['zalo_phone', '091234567'],
    'a Zalo number not starting with 0' => ['zalo_phone', '8491234567'],
    'a bad email' => ['email', 'hello'],
    'a long address' => ['address', str_repeat('a', 501)],
    'a map on another site' => ['google_maps_embed', 'https://evil.example/maps/embed'],
    'a lookalike map path' => ['google_maps_embed', 'https://www.google.com/maps/embedded'],
    'a map that breaks out of the attribute' => ['google_maps_embed', 'https://www.google.com/maps/embed?"><script>'],
    'a pasted frame of another site' => ['google_maps_embed', '<iframe src="https://evil.example"></iframe>'],
    'an old Analytics code' => ['ga_measurement_id', 'UA-1234-1'],
    'an Analytics code with markup' => ['ga_measurement_id', "G-ABC';alert(1)"],
    'a verification code with markup' => ['gsc_verification', 'abc"><script>'],
    'a bad notification email' => ['notify_email', 'sales@'],
]);

it('takes the value out of a pasted tag', function (string $field, string $pasted, string $expected) {
    $this->actingAs(superAdmin());

    Livewire::test(ManageSettings::class)
        ->fillForm([$field => $pasted])
        ->assertSchemaStateSet([$field => $expected])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(Setting::valueOf($field))->toBe($expected);
})->with([
    'a map frame' => [
        'google_maps_embed',
        '<iframe src="https://www.google.com/maps/embed?pb=!1m18&amp;hl=vi" width="600" height="450" loading="lazy"></iframe>',
        'https://www.google.com/maps/embed?pb=!1m18&hl=vi',
    ],
    'a verification meta tag' => ['gsc_verification', '<meta name="google-site-verification" content="abc_DEF-123" />', 'abc_DEF-123'],
]);

it('stores nothing for an emptied field', function () {
    $this->actingAs(superAdmin());
    Setting::create(['setting_key' => 'hotline', 'setting_value' => '0912345678']);

    Livewire::test(ManageSettings::class)
        ->fillForm(['hotline' => ''])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(Setting::query()->findOrFail('hotline')->setting_value)->toBeNull()
        ->and(Setting::valueOf('hotline'))->toBeNull();
});

it('does not save once the permission has been taken away', function () {
    $this->actingAs(userWithPermissions('View:ManageSettings'));
    $page = Livewire::test(ManageSettings::class)->fillForm(['site_name' => 'Tên mới']);

    Role::findByName('editor')->syncPermissions([]);
    auth()->user()->unsetRelation('roles');

    $page->call('save')->assertForbidden();

    expect(Setting::count())->toBe(0);
});
