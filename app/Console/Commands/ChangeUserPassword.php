<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;

use function Laravel\Prompts\search;
use function Laravel\Prompts\text;

/**
 * Sets a user's password so their account can be signed in to by hand. Local use only.
 */
#[Signature('test:password
    {user? : Email hoặc id của người dùng (bỏ trống để tìm và chọn)}
    {password? : Mật khẩu mới (bỏ trống để nhập, mặc định "password")}')]
#[Description('Đổi mật khẩu của một người dùng, chỉ dùng khi phát triển')]
class ChangeUserPassword extends Command
{
    public function handle(): int
    {
        if (app()->isProduction()) {
            $this->components->error('Lệnh này chỉ dùng để thử nghiệm ở máy local.');

            return self::FAILURE;
        }

        $user = $this->resolveUser();

        if (! $user) {
            $this->components->error('Không tìm thấy người dùng. Hãy nhập đúng email hoặc id.');

            return self::FAILURE;
        }

        $password = $this->argument('password') ?? text(
            label: "Mật khẩu mới cho {$user->email}",
            default: 'password',
            required: true,
        );

        $user->update(['password_hash' => $password]);

        $this->components->info("Đã đổi mật khẩu của {$user->email}.");

        return self::SUCCESS;
    }

    private function resolveUser(): ?User
    {
        $needle = $this->argument('user') ?? search(
            label: 'Chọn người dùng',
            options: fn (string $value): array => User::query()
                ->when($value !== '', fn (Builder $query) => $query->where(fn (Builder $match) => $match
                    ->where('name', 'like', "%{$value}%")
                    ->orWhere('email', 'like', "%{$value}%")))
                ->orderBy('id')
                ->limit(15)
                ->get()
                ->mapWithKeys(fn (User $user): array => [$user->id => "{$user->name} <{$user->email}>"])
                ->all(),
        );

        return User::query()
            ->where(ctype_digit((string) $needle) ? 'id' : 'email', $needle)
            ->first();
    }
}
