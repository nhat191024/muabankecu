<?php

namespace App\Models;

use App\Enums\PageType;
use App\Enums\PublishStatus;
use App\Models\Concerns\HasOptimizedImages;
use App\Models\Concerns\HasPublicUrl;
use App\Models\Concerns\HasSeoMeta;
use Database\Factories\PageFactory;
use Filament\Forms\Components\RichEditor\FileAttachmentProviders\SpatieMediaLibraryFileAttachmentProvider;
use Filament\Forms\Components\RichEditor\Models\Concerns\InteractsWithRichContent;
use Filament\Forms\Components\RichEditor\Models\Contracts\HasRichContent;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Spatie\MediaLibrary\HasMedia;

/**
 * @property int $id
 * @property PageType $type
 * @property string $title
 * @property string $slug
 * @property string|null $content
 * @property string|null $area_name
 * @property PublishStatus $status
 * @property string|null $meta_title
 * @property string|null $meta_description
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'type',
    'title',
    'slug',
    'content',
    'area_name',
    'status',
    'meta_title',
    'meta_description',
])]
class Page extends Model implements HasMedia, HasRichContent
{
    /**
     * The pages the site is built around, keyed by slug, with their default titles.
     *
     * @var array<string, string>
     */
    public const array SYSTEM_PAGES = [
        'home' => 'Trang chủ',
        'san-pham' => 'Sản phẩm',
        'tin-tuc' => 'Tin tức',
        'lien-he' => 'Liên hệ',
    ];

    /**
     * Addresses the site uses itself, which a page therefore cannot take.
     *
     * @var list<string>
     */
    public const array RESERVED_SLUGS = [
        'admin', 'san-pham', 'tin-tuc', 'danh-muc', 'lien-he', 'home', 'up',
        'storage', 'livewire', 'filament', 'build', 'css', 'js', 'fonts',
    ];

    /** @use HasFactory<PageFactory> */
    use HasFactory, HasOptimizedImages, HasPublicUrl, HasSeoMeta, InteractsWithRichContent;

    protected static function booted(): void
    {
        static::saving(function (Page $page): void {
            // Only area pages are about a place; a type change must not leave the old one behind.
            if ($page->type !== PageType::Area) {
                $page->area_name = null;
            }
        });
    }

    /**
     * A system page, or an unsaved one with the default title when it has not been seeded.
     */
    public static function system(string $slug): self
    {
        return self::query()->where('type', PageType::System)->where('slug', $slug)->first()
            ?? new self(['type' => PageType::System, 'slug' => $slug, 'title' => self::SYSTEM_PAGES[$slug]]);
    }

    /**
     * The pages visitors can see.
     *
     * @param  Builder<Page>  $query
     */
    #[Scope]
    protected function published(Builder $query): void
    {
        $query->where('status', PublishStatus::Published);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => PageType::class,
            'status' => PublishStatus::class,
        ];
    }

    public function registerMediaCollections(): void
    {
        $this->addImageCollection('cover')->singleFile();
        $this->addImageCollection('og')->singleFile();
        $this->addImageCollection('content');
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
        return ['content'];
    }

    protected function pathForSlug(string $slug): ?string
    {
        return $this->type === PageType::System ? null : '/'.$slug;
    }

    protected function isPublic(): bool
    {
        return $this->status === PublishStatus::Published;
    }

    protected function wasPublic(): bool
    {
        // A page created without a status is a draft, whatever the instance holds.
        return in_array($this->getOriginal('status'), [PublishStatus::Published, PublishStatus::Hidden], true);
    }

    protected function fallbackPath(): string
    {
        return '/';
    }
}
