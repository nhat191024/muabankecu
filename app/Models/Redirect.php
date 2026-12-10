<?php

namespace App\Models;

use Database\Factories\RedirectFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * @property int $id
 * @property string $from_path
 * @property string $to_path
 * @property int $status_code
 * @property Carbon|null $created_at
 */
#[Fillable(['from_path', 'to_path', 'status_code'])]
class Redirect extends Model
{
    /** @use HasFactory<RedirectFactory> */
    use HasFactory;

    const UPDATED_AT = null;

    /**
     * Send visitors of one path to another, without creating loops or chains.
     */
    public static function record(string $from, string $to): void
    {
        if ($from === $to) {
            return;
        }

        DB::transaction(function () use ($from, $to): void {
            self::release($to);

            self::query()->where('to_path', $from)->update(['to_path' => $to]);

            self::query()->updateOrCreate(['from_path' => $from], ['to_path' => $to, 'status_code' => 301]);
        });
    }

    /**
     * Send everything that points at this row's path straight to its target.
     */
    public function repointIncoming(): void
    {
        self::query()->where('to_path', $this->from_path)->update(['to_path' => $this->to_path]);
    }

    /**
     * Free a path that has content again.
     */
    public static function release(string $path): void
    {
        self::query()->where('from_path', $path)->delete();
    }
}
