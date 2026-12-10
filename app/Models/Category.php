<?php

namespace App\Models;

use App\Enums\CategoryType;
use App\Exceptions\CategoryInUseException;
use App\Models\Concerns\HasOptimizedImages;
use App\Models\Concerns\HasPublicUrl;
use App\Models\Concerns\HasSeoMeta;
use Database\Factories\CategoryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Spatie\MediaLibrary\HasMedia;

/**
 * @property int $id
 * @property int|null $parent_id
 * @property CategoryType $type
 * @property string $name
 * @property string $slug
 * @property string|null $description
 * @property int $sort_order
 * @property bool $is_visible
 * @property string|null $meta_title
 * @property string|null $meta_description
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Category|null $parent
 * @property-read Collection<int, Category> $children
 * @property-read Collection<int, Product> $products
 * @property-read Collection<int, Post> $posts
 */
#[Fillable([
    'parent_id',
    'type',
    'name',
    'slug',
    'description',
    'sort_order',
    'is_visible',
    'meta_title',
    'meta_description',
])]
class Category extends Model implements HasMedia
{
    /** @use HasFactory<CategoryFactory> */
    use HasFactory, HasOptimizedImages, HasPublicUrl, HasSeoMeta;

    /**
     * Mirrors the database default, so a new category counts as visible.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_visible' => true,
    ];

    /**
     * The visible product categories as a tree, in one query. A hidden category
     * takes its whole branch with it.
     *
     * @return Collection<int, Category>
     */
    public static function visibleProductTree(): Collection
    {
        $categories = self::query()
            ->where('type', CategoryType::Product)
            ->where('is_visible', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        foreach ($categories as $category) {
            $category->setRelation('children', $categories->where('parent_id', $category->id)->values());
        }

        return $categories->whereNull('parent_id')->values();
    }

    /**
     * A product category visitors can open: it and every category above it are visible.
     * Its parents and visible children come loaded, from a single query.
     */
    public static function findVisibleBySlug(string $slug): ?self
    {
        return self::searchTree(self::visibleProductTree(), null, $slug);
    }

    /**
     * Walk the tree down to the slug, giving every category passed its parent.
     *
     * @param  Collection<int, Category>  $categories
     */
    private static function searchTree(Collection $categories, ?self $parent, string $slug): ?self
    {
        foreach ($categories as $category) {
            $category->setRelation('parent', $parent);

            if ($category->slug === $slug) {
                return $category;
            }

            $found = self::searchTree($category->children, $category, $slug);

            if ($found !== null) {
                return $found;
            }
        }

        return null;
    }

    /**
     * The way from the top level down to a product category, cut short at the first hidden one.
     *
     * @return list<Category>
     */
    public static function visibleTrailTo(int $categoryId): array
    {
        $categories = self::query()->where('type', CategoryType::Product)->get()->keyBy('id');
        $path = [];

        // A loop already in the data must not keep this running.
        for (
            $category = $categories->get($categoryId);
            $category !== null && ! array_key_exists($category->id, $path);
            $category = $category->parent_id === null ? null : $categories->get($category->parent_id)
        ) {
            $path[$category->id] = $category;
        }

        $trail = [];

        foreach (array_reverse($path) as $category) {
            if (! $category->is_visible) {
                break;
            }

            $trail[] = $category;
        }

        return $trail;
    }

    /**
     * The categories above this one, from the top level down.
     *
     * @return list<Category>
     */
    public function ancestors(): array
    {
        $ancestors = [];

        for ($category = $this->parent; $category !== null; $category = $category->parent) {
            array_unshift($ancestors, $category);
        }

        return $ancestors;
    }

    /**
     * The ids of this category and everything under it in the loaded children,
     * which for a category of the visible tree leaves hidden branches out.
     *
     * @return list<int>
     */
    public function branchIds(): array
    {
        $ids = [$this->id];

        foreach ($this->children as $child) {
            array_push($ids, ...$child->branchIds());
        }

        return $ids;
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => CategoryType::class,
            'is_visible' => 'boolean',
        ];
    }

    /**
     * Refuse before the media library removes the files: the database would only
     * reject the delete afterwards, when the images are already gone.
     *
     * @throws CategoryInUseException
     */
    public function delete(): ?bool
    {
        if ($this->isInUse()) {
            throw new CategoryInUseException($this);
        }

        return parent::delete();
    }

    /**
     * Whether child categories, products or posts still belong to the category.
     */
    public function isInUse(): bool
    {
        return $this->children()->exists() || $this->products()->exists() || $this->posts()->exists();
    }

    /**
     * The ids of every category below this one, at any depth.
     *
     * @return list<int>
     */
    public function descendantIds(): array
    {
        $found = [];
        $parentIds = [$this->id];

        while ($parentIds !== []) {
            $children = self::query()
                ->whereIn('parent_id', $parentIds)
                // A loop already in the data must not keep this running.
                ->whereKeyNot([$this->id, ...$found])
                ->get(['id']);

            $parentIds = [];

            foreach ($children as $child) {
                $parentIds[] = $child->id;
                $found[] = $child->id;
            }
        }

        return $found;
    }

    public function registerMediaCollections(): void
    {
        $this->addImageCollection('og')->singleFile();
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'parent_id');
    }

    /**
     * @return HasMany<Category, $this>
     */
    public function children(): HasMany
    {
        return $this->hasMany(Category::class, 'parent_id');
    }

    /**
     * @return HasMany<Product, $this>
     */
    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    /**
     * @return HasMany<Post, $this>
     */
    public function posts(): HasMany
    {
        return $this->hasMany(Post::class);
    }

    protected function seoDescriptionSources(): array
    {
        return ['description'];
    }

    protected function pathForSlug(string $slug): ?string
    {
        return $this->type === CategoryType::Product ? '/danh-muc/'.$slug : null;
    }

    protected function isPublic(): bool
    {
        return $this->is_visible;
    }

    protected function wasPublic(): bool
    {
        return true;
    }

    protected function fallbackPath(): string
    {
        return '/san-pham';
    }
}
