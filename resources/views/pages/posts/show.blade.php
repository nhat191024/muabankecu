<?php

use App\Models\Post;
use App\Services\StructuredData;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Volt\Component;

new class extends Component
{
    #[Locked]
    public string $slug = '';

    public function mount(string $slug): void
    {
        $this->slug = $slug;
    }

    public function rendering(View $view): void
    {
        $post = Post::query()->published()->where('slug', $this->slug)->with(['media', 'category'])->firstOrFail();

        $view->with([
            'post' => $post,
            'products' => $post->products()->published()->with('media')->get(),
            'related' => $post->related(),
            'article' => StructuredData::article($post),
        ])
            ->title($post->seoTitle())
            ->layoutData(['description' => $post->seoDescription(), 'record' => $post, 'ogType' => 'article']);
    }
}; ?>

<div class="flex flex-col gap-4">
    <x-site.json-ld :data="$article" />

    <article class="panel flex flex-col gap-4">
        <x-site.breadcrumb :items="[['label' => 'Tin tức', 'url' => route('posts.index')], ['label' => $post->title]]" />

        <header class="flex flex-col gap-2">
            <h1 class="text-2xl font-bold">{{ $post->title }}</h1>
            <p class="flex flex-wrap gap-x-3 text-sm text-muted-foreground">
                @if ($post->published_at)
                    <time datetime="{{ $post->published_at->toDateString() }}">{{ $post->published_at->format('d/m/Y') }}</time>
                @endif

                @if ($post->category)
                    <span>{{ $post->category->name }}</span>
                @endif
            </p>
        </header>

        @if ($cover = $post->getFirstMedia('cover'))
            <img
                src="{{ $cover->getUrl('large') }}"
                srcset="{{ $cover->getUrl('medium') }} 800w, {{ $cover->getUrl('large') }} 1600w"
                sizes="(min-width: 48rem) 48rem, 100vw"
                alt="{{ $post->title }}"
                width="1600"
                height="900"
                fetchpriority="high"
                class="aspect-video w-full max-w-3xl rounded-xl bg-muted object-cover"
            >
        @endif

        @if (filled($post->content))
            <x-site.rich-content :html="$post->renderRichContent('content')" class="max-w-3xl" />
        @endif
    </article>

    @if ($products->isNotEmpty())
        <section aria-labelledby="related-products" class="panel">
            <h2 id="related-products" class="text-xl font-bold">Sản phẩm liên quan</h2>
            <ul class="mt-3 grid grid-cols-2 gap-3 md:grid-cols-4 md:gap-4">
                @foreach ($products as $product)
                    <li wire:key="product-{{ $product->id }}">
                        <x-site.product-card :$product heading="h3" />
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    @if ($related->isNotEmpty())
        <section aria-labelledby="related-posts" class="panel">
            <h2 id="related-posts" class="text-xl font-bold">Bài viết liên quan</h2>
            <ul class="mt-3 grid gap-3 md:grid-cols-3 md:gap-4">
                @foreach ($related as $item)
                    <li wire:key="related-{{ $item->id }}">
                        <x-site.post-card :post="$item" heading="h3" />
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    <x-site.contact-block class="max-w-3xl" />
</div>
