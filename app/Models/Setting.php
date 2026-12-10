<?php

namespace App\Models;

use Database\Factories\SettingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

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
}
