<?php

use App\Enums\PageType;
use App\Models\Page;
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
        // System pages have their own addresses.
        $page = Page::query()
            ->published()
            ->whereIn('type', [PageType::Static, PageType::Area])
            ->where('slug', $this->slug)
            ->with('media')
            ->firstOrFail();

        $view->with('page', $page)
            ->title($page->seoTitle())
            ->layoutData(['description' => $page->seoDescription(), 'record' => $page]);
    }
}; ?>

<div class="flex flex-col gap-4">
    <article class="panel flex flex-col gap-4">
        <x-site.breadcrumb :items="[['label' => $page->title]]" />

        <h1 class="text-2xl font-bold">{{ $page->title }}</h1>

        @if ($cover = $page->getFirstMedia('cover'))
            <img
                src="{{ $cover->getUrl('large') }}"
                srcset="{{ $cover->getUrl('medium') }} 800w, {{ $cover->getUrl('large') }} 1600w"
                sizes="(min-width: 48rem) 48rem, 100vw"
                alt="{{ $page->title }}"
                width="1600"
                height="900"
                fetchpriority="high"
                class="aspect-video w-full max-w-3xl rounded-xl bg-muted object-cover"
            >
        @endif

        @if (filled($page->content))
            <x-site.rich-content :html="$page->renderRichContent('content')" class="max-w-3xl" />
        @endif
    </article>

    <x-site.contact-block class="max-w-3xl" />
</div>
