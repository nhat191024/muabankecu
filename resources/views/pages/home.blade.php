<?php

use App\Livewire\SystemPageComponent;
use App\Models\Banner;
use App\Models\Category;
use App\Models\Post;
use App\Models\Product;
use App\Models\Setting;
use App\Services\StructuredData;

new class extends SystemPageComponent
{
    private const int PRODUCTS_PER_CATEGORY = 8;

    private const int LATEST_POSTS = 3;

    protected function systemPageSlug(): string
    {
        return 'home';
    }

    /**
     * @return array<string, mixed>
     */
    public function with(): array
    {
        // One query per top category, so the number does not grow with the products.
        $sections = Category::visibleProductTree()
            ->map(fn (Category $category): array => [
                'category' => $category,
                'products' => Product::query()
                    ->published()
                    ->whereIn('category_id', $category->branchIds())
                    ->newest()
                    ->limit(self::PRODUCTS_PER_CATEGORY)
                    ->with('media')
                    ->get(),
            ])
            ->filter(fn (array $section): bool => $section['products']->isNotEmpty());

        return [
            'banners' => Banner::shown(),
            'siteName' => Setting::siteName(),
            'organization' => StructuredData::organization(),
            'sections' => $sections,
            'posts' => Post::query()->published()->newest()->limit(self::LATEST_POSTS)->with('media')->get(),
        ];
    }
}; ?>

<div class="flex flex-col gap-4">
    <x-site.json-ld :data="$organization" />

    <div class="flex items-start gap-4">
        <x-site.category-sidebar class="w-64 shrink-0" />

        <div class="flex min-w-0 flex-1 flex-col gap-4">
            @if ($banners->isNotEmpty())
                <x-site.banner-slider :$banners :site-name="$siteName" />
            @endif

            <div class="panel flex flex-col gap-4">
                <h1 class="text-2xl font-bold">{{ $page->title }}</h1>

                @if (filled($page->content))
                    <x-site.rich-content :html="$page->renderRichContent('content')" />
                @endif

                <x-site.contact-buttons class="sm:max-w-md" />
            </div>
        </div>
    </div>

    @foreach ($sections as ['category' => $category, 'products' => $products])
        <section wire:key="category-{{ $category->id }}" aria-labelledby="category-{{ $category->id }}" class="overflow-hidden rounded-xl border bg-card">
            <div class="flex items-center justify-between gap-3 border-b-2 border-primary pr-2">
                <h2 id="category-{{ $category->id }}" class="bg-primary px-4 py-3 text-lg font-bold text-primary-foreground">{{ $category->name }}</h2>

                <div class="flex items-center gap-4">
                    @if ($category->children->isNotEmpty())
                        <ul class="hidden gap-4 text-sm lg:flex">
                            @foreach ($category->children->take(4) as $child)
                                <li><a href="{{ $child->publicPath() }}" class="hover:text-primary">{{ $child->name }}</a></li>
                            @endforeach
                        </ul>
                    @endif

                    <a href="{{ $category->publicPath() }}" class="btn h-11 px-4" data-variant="outline">Xem thêm<span class="sr-only"> {{ $category->name }}</span></a>
                </div>
            </div>

            <ul class="grid grid-cols-2 gap-3 p-3 md:grid-cols-4 md:gap-4 md:p-4">
                @foreach ($products as $product)
                    <li wire:key="product-{{ $product->id }}">
                        <x-site.product-card :$product heading="h3" />
                    </li>
                @endforeach
            </ul>
        </section>
    @endforeach

    @if ($posts->isNotEmpty())
        <section aria-labelledby="latest-posts" class="panel">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b-2 border-primary pb-3">
                <h2 id="latest-posts" class="text-xl font-bold">Tin tức mới</h2>
                <a href="{{ route('posts.index') }}" class="btn h-11 px-4" data-variant="outline">Xem tất cả tin tức</a>
            </div>

            <ul class="mt-4 grid gap-3 md:grid-cols-3 md:gap-4">
                @foreach ($posts as $post)
                    <li wire:key="post-{{ $post->id }}">
                        <x-site.post-card :$post heading="h3" />
                    </li>
                @endforeach
            </ul>
        </section>
    @endif
</div>
