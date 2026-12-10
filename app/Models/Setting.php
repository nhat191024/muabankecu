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

    /**
     * The name the website goes by.
     */
    public static function siteName(): string
    {
        $name = self::valueOf('site_name');

        return filled($name) ? $name : (string) config('app.name');
    }

    /**
     * A link that dials the hotline, or null without one.
     */
    public static function telUrl(): ?string
    {
        $number = (string) preg_replace('/[^0-9+]/', '', (string) self::valueOf('hotline'));

        return $number === '' ? null : 'tel:'.$number;
    }

    /**
     * A link that opens a Zalo chat with the shop, or null without a number.
     */
    public static function zaloUrl(): ?string
    {
        $phone = (string) preg_replace('/[^0-9]/', '', (string) self::valueOf('zalo_phone'));

        return $phone === '' ? null : 'https://zalo.me/'.$phone;
    }

    /**
     * The Google Maps frame to show, or null. Any other address is not framed.
     */
    public static function mapEmbedUrl(): ?string
    {
        $url = (string) self::valueOf('google_maps_embed');

        return str_starts_with($url, 'https://www.google.com/maps/embed') ? $url : null;
    }

    /**
     * Whether there is any way to reach the shop to show.
     */
    public static function hasContactDetails(): bool
    {
        return self::telUrl() !== null
            || self::zaloUrl() !== null
            || filled(self::valueOf('email'))
            || filled(self::valueOf('address'));
    }

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget(self::CACHE_KEY));
        static::deleted(fn () => Cache::forget(self::CACHE_KEY));
    }
}
