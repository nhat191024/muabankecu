<?php

namespace App\Models;

use App\Enums\MenuLocation;
use Database\Factories\MenuItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int|null $parent_id
 * @property MenuLocation $location
 * @property string $label
 * @property string $url
 * @property int $sort_order
 * @property bool $is_visible
 * @property-read MenuItem|null $parent
 * @property-read Collection<int, MenuItem> $children
 */
#[WithoutTimestamps]
#[Fillable(['parent_id', 'location', 'label', 'url', 'sort_order', 'is_visible'])]
class MenuItem extends Model
{
    /** @use HasFactory<MenuItemFactory> */
    use HasFactory;

    /**
     * The visible items of one menu with their visible children, in one query.
     * A hidden parent takes its children with it.
     *
     * @return Collection<int, MenuItem>
     */
    public static function tree(MenuLocation $location): Collection
    {
        $items = self::query()
            ->where('location', $location)
            ->where('is_visible', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        foreach ($items as $item) {
            $item->setRelation('children', $items->where('parent_id', $item->id)->values());
        }

        return $items->whereNull('parent_id')->values();
    }

    /**
     * Whether the item links to the page being viewed.
     */
    public function isCurrent(): bool
    {
        return rtrim(url($this->url), '/') === request()->url();
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'location' => MenuLocation::class,
            'is_visible' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<MenuItem, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(MenuItem::class, 'parent_id');
    }

    /**
     * @return HasMany<MenuItem, $this>
     */
    public function children(): HasMany
    {
        return $this->hasMany(MenuItem::class, 'parent_id');
    }
}
