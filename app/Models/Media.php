<?php

namespace App\Models;

use Database\Factories\MediaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $path
 * @property string|null $alt_text
 * @property int|null $width
 * @property int|null $height
 * @property string|null $mime_type
 * @property int|null $size_bytes
 * @property Carbon|null $created_at
 * @property-read Collection<int, Product> $products
 */
#[Fillable(['path', 'alt_text', 'width', 'height', 'mime_type', 'size_bytes'])]
class Media extends Model
{
    /** @use HasFactory<MediaFactory> */
    use HasFactory;

    const UPDATED_AT = null;

    /**
     * @return BelongsToMany<Product, $this>
     */
    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'product_images')->withPivot('sort_order');
    }
}
