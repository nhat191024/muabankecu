<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    /**
     * Create the setting keys, leaving existing values untouched.
     */
    public function run(): void
    {
        $keys = [
            'site_name',
            'hotline',
            'zalo_phone',
            'email',
            'address',
            'google_maps_embed',
            'ga_measurement_id',
            'gsc_verification',
            'notify_email',
        ];

        foreach ($keys as $key) {
            Setting::firstOrCreate(['setting_key' => $key]);
        }
    }
}
