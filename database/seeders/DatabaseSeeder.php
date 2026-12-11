<?php

namespace Database\Seeders;

use App\Models\User;
use BezhanSalleh\FilamentShield\Support\Utils;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Spatie\Permission\PermissionRegistrar;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            PageSeeder::class,
            SettingSeeder::class,
            SiteContentSeeder::class,
            ShieldSeeder::class,
        ]);

        // Model events are off here, so the permission cache does not refresh itself.
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        // Tài khoản thử có mật khẩu mặc định, chỉ tạo ở máy local.
        if (app()->isLocal()) {
            $testUser = User::where('email', 'test@example.com')->first()
                ?? User::factory()->create([
                    'name' => 'Test User',
                    'email' => 'test@example.com',
                ]);

            $testUser->assignRole(Utils::getSuperAdminName());
        }
    }
}
