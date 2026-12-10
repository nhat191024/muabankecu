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
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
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
