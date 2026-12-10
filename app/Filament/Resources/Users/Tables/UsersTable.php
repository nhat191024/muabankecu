<?php

namespace App\Filament\Resources\Users\Tables;

use App\Models\User;
use BezhanSalleh\FilamentShield\Support\Utils;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('roles'))
            ->columns([
                TextColumn::make('name')
                    ->label('Họ tên')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('email')
                    ->label('Email')
                    ->searchable(),
                TextColumn::make('role_names')
                    ->label('Vai trò')
                    ->badge()
                    ->state(fn (User $record): array => $record->roles
                        ->pluck('name')
                        ->reject(fn (string $name): bool => $name === Utils::getSuperAdminName() && ! auth()->user()?->isSuperAdmin())
                        ->values()
                        ->all()),
                IconColumn::make('is_active')
                    ->label('Hoạt động')
                    ->boolean(),
                TextColumn::make('last_login_at')
                    ->label('Đăng nhập gần nhất')
                    ->dateTime('d/m/Y H:i')
                    ->placeholder('Chưa đăng nhập')
                    ->sortable(),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }
}
