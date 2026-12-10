<?php

namespace App\Models;

use App\Enums\PublishStatus;
use App\Models\Concerns\HasOptimizedImages;
use App\Models\Concerns\HasPublicUrl;
use App\Models\Concerns\HasSeoMeta;
use App\Models\Concerns\SetsPublishedAt;
use Carbon\CarbonImmutable;
use Database\Factories\ProductFactory;
use Filament\Forms\Components\RichEditor\FileAttachmentProviders\SpatieMediaLibraryFileAttachmentProvider;
use Filament\Forms\Components\RichEditor\Models\Concerns\InteractsWithRichContent;
use Filament\Forms\Components\RichEditor\Models\Contracts\HasRichContent;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Spatie\MediaLibrary\HasMedia;

/**
 * @property int $id
 * @property int $category_id
 * @property string $code
 * @property string $name
 * @property string $slug
 * @property string|null $short_description
 * @property string|null $description
 * @property PublishStatus $status
 * @property CarbonImmutable|null $published_at
 * @property string|null $meta_title
 * @property string|null $meta_description
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Category $category
 * @property-read Collection<int, Post> $posts
 * @property-read Collection<int, ContactMessage> $contactMessages
 */
#[Fillable([
    'category_id',
    'code',
    'name',
    'slug',
    'short_description',
    'description',
    'status',
    'published_at',
    'meta_title',
    'meta_description',
])]
class Product extends Model implements HasMedia, HasRichContent
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory, HasOptimizedImages, HasPublicUrl, HasSeoMeta, InteractsWithRichContent, SetsPublishedAt;

    /** The longest search term that is looked at. */
    public const int SEARCH_LENGTH = 100;

    /**
     * The products visitors can see.
     *
     * @param  Builder<Product>  $query
     */
    #[Scope]
    protected function published(Builder $query): void
    {
        $query->where('status', PublishStatus::Published);
    }

    /**
     * Products where every word of the term is in the name, the code or the slug.
     * The slug lets a word typed without accents find an accented name.
     *
     * @param  Builder<Product>  $query
     */
    #[Scope]
    protected function matching(Builder $query, string $term): void
    {
        $words = preg_split('/\s+/u', mb_substr($term, 0, self::SEARCH_LENGTH), -1, PREG_SPLIT_NO_EMPTY);

        foreach ($words ?: [] as $word) {
            // "!" escapes the wildcards: both MySQL and SQLite accept it as the escape character.
            $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $word).'%';
            $slug = Str::slug($word);

            $query->where(function (Builder $query) use ($pattern, $slug): void {
                $query->whereRaw("name like ? escape '!'", [$pattern])
                    ->orWhereRaw("code like ? escape '!'", [$pattern]);

                // A word made of symbols only has no slug, and an empty one would match everything.
                if ($slug !== '') {
                    $query->orWhere('slug', 'like', '%'.$slug.'%');
                }
            });
        }
    }

    /**
     * Other published products of the same category, newest first.
     *
     * @return Collection<int, Product>
     */
    public function related(int $limit = 4): Collection
    {
        return self::query()
            ->published()
            ->where('category_id', $this->category_id)
            ->whereKeyNot($this->id)
            ->newest()
            ->limit($limit)
            ->with('media')
            ->get();
    }

    /**
     * Latest first; the id settles equal dates.
     *
     * @param  Builder<Product>  $query
     */
    #[Scope]
    protected function newest(Builder $query): void
    {
        $query->latest('published_at')->latest('id');
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => PublishStatus::class,
            'published_at' => 'datetime',
        ];
    }

    /**
     * Whether visitors have ever been able to open the product.
     */
    public function hasBeenPublished(): bool
    {
        return $this->published_at !== null;
    }

    public function registerMediaCollections(): void
    {
        $this->addImageCollection('images');
        $this->addImageCollection('og')->singleFile();
        $this->addImageCollection('content');
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * @return BelongsToMany<Post, $this>
     */
    public function posts(): BelongsToMany
    {
        return $this->belongsToMany(Post::class, 'post_products')->withPivot('sort_order');
    }

    /**
     * @return HasMany<ContactMessage, $this>
     */
    public function contactMessages(): HasMany
    {
        return $this->hasMany(ContactMessage::class);
    }

    protected function setUpRichContent(): void
    {
        $this->registerRichContent('description')
            ->fileAttachmentsVisibility('public')
            // The provider defaults to private files and a collection named after the column.
            ->fileAttachmentProvider(
                SpatieMediaLibraryFileAttachmentProvider::make()
                    ->collection('content')
                    ->conversion('large'),
            );
    }

    protected function seoDescriptionSources(): array
    {
        return ['short_description', 'description'];
    }

    protected function pathForSlug(string $slug): ?string
    {
        return '/san-pham/'.$slug;
    }

    protected function isPublic(): bool
    {
        return $this->status === PublishStatus::Published;
    }

    protected function wasPublic(): bool
    {
        return $this->getOriginal('published_at') !== null;
    }

    protected function fallbackPath(): string
    {
        return '/san-pham';
    }
}
