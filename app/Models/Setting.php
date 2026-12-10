<?php

namespace App\Models;

use Database\Factories\SettingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

/**
 * @property string $setting_key
 * @property string|null $setting_value
 * @property Carbon|null $updated_at
 */
#[Table(key: 'setting_key', keyType: 'string', incrementing: false)]
#[Fillable(['setting_key', 'setting_value'])]
class Setting extends Model
{
    /** @use HasFactory<SettingFactory> */
    use HasFactory;

    const CREATED_AT = null;

    private const string CACHE_KEY = 'settings';

    /**
     * Every setting, keyed by name. The site reads its configuration through here.
     *
     * @return array<string, string|null>
     */
    public static function cached(): array
    {
        // Plain arrays only: the cache is not allowed to unserialize objects.
        return Cache::rememberForever(self::CACHE_KEY, function (): array {
            $settings = [];

            foreach (self::query()->get() as $setting) {
                $settings[$setting->setting_key] = $setting->setting_value;
            }

            return $settings;
        });
    }

    public static function valueOf(string $key): ?string
    {
        return self::cached()[$key] ?? null;
    }

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget(self::CACHE_KEY));
        static::deleted(fn () => Cache::forget(self::CACHE_KEY));
    }
}
