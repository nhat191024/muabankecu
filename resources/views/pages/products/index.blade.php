<?php

use App\Livewire\ProductListComponent;
use App\Models\Category;
use App\Models\Page;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\View\View;

new class extends ProductListComponent
{
    protected function listUrl(): string
    {
        return route('products.index');
    }

    protected function categoryIds(): ?array
    {
        return null;
    }

    protected function filterCategories(): Collection
    {
        return Category::visibleProductTree();
    }

    protected function composePage(View $view): void
    {
        $page = Page::system('san-pham');

        $view->with('page', $page)
            ->title($page->seoTitle())
            ->layoutData(['description' => $page->seoDescription(), 'record' => $page]);
    }
}; ?>

<div>
    <x-site.breadcrumb :items="[['label' => $page->title]]" class="mb-4" />

    <h1 class="text-2xl font-bold">{{ $page->title }}</h1>

    @if ($term !== '')
        <p class="mt-1 text-muted-foreground">Kết quả cho “{{ $term }}”</p>
    @elseif ($products->currentPage() === 1 && filled($page->content))
        <x-site.rich-content :html="$page->renderRichContent('content')" class="mt-3" />
    @endif

    <div class="mt-4">
        <x-site.product-listing
            :$products
            :$filters
            :$sort
            :query-string="$queryString"
            :first-page-url="$firstPageUrl"
            :tel-url="$telUrl"
            :$hotline
        />
    </div>
</div>
