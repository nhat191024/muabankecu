<?php

namespace App\Models;

use App\Enums\ContactMessageStatus;
use Carbon\CarbonImmutable;
use Database\Factories\ContactMessageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int|null $product_id
 * @property string $full_name
 * @property string $phone
 * @property string $content
 * @property string|null $source_url
 * @property ContactMessageStatus $status
 * @property CarbonImmutable|null $consented_at
 * @property CarbonImmutable|null $notified_at
 * @property CarbonImmutable|null $handled_at
 * @property Carbon|null $created_at
 * @property-read Product|null $product
 */
#[Fillable([
    'product_id',
    'full_name',
    'phone',
    'content',
    'source_url',
    'status',
    'consented_at',
    'notified_at',
    'handled_at',
])]
class ContactMessage extends Model
{
    /** @use HasFactory<ContactMessageFactory> */
    use HasFactory;

    const UPDATED_AT = null;

    protected static function booted(): void
    {
        static::saving(function (ContactMessage $message): void {
            if ($message->status !== ContactMessageStatus::Handled) {
                $message->handled_at = null;
            } elseif ($message->handled_at === null) {
                $message->handled_at = now();
            }
        });
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ContactMessageStatus::class,
            'consented_at' => 'datetime',
            'notified_at' => 'datetime',
            'handled_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
