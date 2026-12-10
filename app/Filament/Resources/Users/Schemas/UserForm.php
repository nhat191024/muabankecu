<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Models\User;
use BezhanSalleh\FilamentShield\Support\Utils;
use Closure;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rules\Password;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Họ tên')
                    ->required()
                    ->maxLength(100),
                TextInput::make('email')
                    ->label('Email')
                    ->email()
                    ->required()
                    ->maxLength(190)
                    ->unique(ignoreRecord: true),
                TextInput::make('password_hash')
                    ->label('Mật khẩu')
                    ->password()
                    ->revealable()
                    ->autocomplete('new-password')
                    ->rule(Password::default())
                    ->formatStateUsing(fn (): ?string => null)
                    ->required(fn (string $operation): bool => $operation === 'create')
                    ->saved(fn (?string $state): bool => filled($state))
                    ->helperText(fn (string $operation): ?string => $operation === 'edit' ? 'Để trống nếu không đổi mật khẩu.' : null),
                Toggle::make('is_active')
                    ->label('Đang hoạt động')
                    ->default(true)
                    ->disabled(fn (?User $record): bool => self::isCurrentUser($record)),
                Select::make('roles')
                    ->label('Vai trò')
                    ->relationship(
                        name: 'roles',
                        titleAttribute: 'name',
                        modifyQueryUsing: fn (Builder $query): Builder => auth()->user()?->isSuperAdmin()
                            ? $query
                            : $query->where('name', '!=', Utils::getSuperAdminName()),
                    )
                    ->multiple()
                    ->preload()
                    ->rule(fn (?User $record): Closure => self::keepOwnSuperAdminRole($record)),
            ]);
    }

    /**
     * Super admins cannot take their own super admin role away.
     */
    private static function keepOwnSuperAdminRole(?User $record): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($record): void {
            if (! self::isCurrentUser($record) || ! $record?->isSuperAdmin()) {
                return;
            }

            $superAdminRoleId = Utils::getRoleModel()::query()->where('name', Utils::getSuperAdminName())->value('id');

            if (! in_array($superAdminRoleId, array_map(intval(...), (array) $value), true)) {
                $fail('Bạn không thể tự gỡ vai trò super_admin của mình.');
            }
        };
    }

    private static function isCurrentUser(?User $record): bool
    {
        return $record !== null && $record->is(auth()->user());
    }
}
