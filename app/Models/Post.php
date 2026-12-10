<?php

namespace App\Models;

use App\Enums\PublishStatus;
use App\Models\Concerns\HasOptimizedImages;
use App\Models\Concerns\HasPublicUrl;
use App\Models\Concerns\HasSeoMeta;
use App\Models\Concerns\SetsPublishedAt;
use Carbon\CarbonImmutable;
use Database\Factories\PostFactory;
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
use Illuminate\Support\Carbon;
use Spatie\MediaLibrary\HasMedia;

/**
 * @property int $id
 * @property int|null $category_id
 * @property int|null $author_id
 * @property string $title
 * @property string $slug
 * @property string|null $excerpt
 * @property string|null $content
 * @property PublishStatus $status
 * @property CarbonImmutable|null $published_at
 * @property string|null $meta_title
 * @property string|null $meta_description
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Category|null $category
 * @property-read User|null $author
 * @property-read Collection<int, Product> $products
 */
#[Fillable([
    'category_id',
    'author_id',
    'title',
    'slug',
    'excerpt',
    'content',
    'status',
    'published_at',
    'meta_title',
    'meta_description',
])]
class Post extends Model implements HasMedia, HasRichContent
{
    /** @use HasFactory<PostFactory> */
    use HasFactory, HasOptimizedImages, HasPublicUrl, HasSeoMeta, InteractsWithRichContent, SetsPublishedAt;

    /**
     * The posts visitors can see.
     *
     * @param  Builder<Post>  $query
     */
    #[Scope]
    protected function published(Builder $query): void
    {
        $query->where('status', PublishStatus::Published);
    }

    /**
     * Latest first; the id settles equal dates.
     *
     * @param  Builder<Post>  $query
     */
    #[Scope]
    protected function newest(Builder $query): void
    {
        $query->latest('published_at')->latest('id');
    }

    /**
     * Other published posts to read next, newest first: from the same category,
     * or from anywhere for a post without one.
     *
     * @return Collection<int, Post>
     */
    public function related(int $limit = 3): Collection
    {
        return self::query()
            ->published()
            ->when($this->category_id !== null, fn (Builder $query): Builder => $query->where('category_id', $this->category_id))
            ->whereKeyNot($this->id)
            ->newest()
            ->limit($limit)
            ->with('media')
            ->get();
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

    public function registerMediaCollections(): void
    {
        $this->addImageCollection('cover')->singleFile();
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
     * @return BelongsTo<User, $this>
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    /**
     * @return BelongsToMany<Product, $this>
     */
    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'post_products')->withPivot('sort_order')->orderByPivot('sort_order');
    }

    protected function setUpRichContent(): void
    {
        $this->registerRichContent('content')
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
        return ['excerpt', 'content'];
    }

    protected function pathForSlug(string $slug): ?string
    {
        return '/tin-tuc/'.$slug;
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
        return '/tin-tuc';
    }
}
