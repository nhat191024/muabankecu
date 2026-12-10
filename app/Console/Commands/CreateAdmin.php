<?php

namespace App\Console\Commands;

use App\Models\User;
use BezhanSalleh\FilamentShield\Support\Utils;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

#[Signature('app:create-admin')]
#[Description('Tạo tài khoản quản trị có vai trò super_admin')]
class CreateAdmin extends Command
{
    public function handle(): int
    {
        $data = [
            'name' => text(label: 'Họ tên', required: true),
            'email' => text(label: 'Email', required: true),
            'password' => password(label: 'Mật khẩu', required: true),
        ];

        $validator = Validator::make($data, [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:190', Rule::unique(User::class)],
            'password' => ['required', Password::defaults()],
        ], attributes: ['name' => 'họ tên', 'email' => 'email', 'password' => 'mật khẩu']);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->components->error($message);
            }

            return self::FAILURE;
        }

        $role = Utils::createRole();

        User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password_hash' => $data['password'],
        ])->assignRole($role);

        $this->components->info("Đã tạo tài khoản {$data['email']}.");

        if ($role->permissions()->doesntExist()) {
            $this->components->warn('Vai trò super_admin chưa có quyền nào. Hãy chạy: php artisan db:seed --class=ShieldSeeder');
        }

        return self::SUCCESS;
    }
}
