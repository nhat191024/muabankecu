<?php

use App\Livewire\ProductListComponent;
use App\Models\Category;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\View\View;
use Livewire\Attributes\Locked;

new class extends ProductListComponent
{
    #[Locked]
    public string $slug = '';

    private ?Category $found = null;

    public function mount(string $slug): void
    {
        $this->slug = $slug;
    }

    /**
     * Looked up again on every request, so a category hidden meanwhile is gone.
     */
    private function category(): Category
    {
        return $this->found ??= Category::findVisibleBySlug($this->slug) ?? abort(404);
    }

    protected function listUrl(): string
    {
        return url((string) $this->category()->publicPath());
    }

    protected function categoryIds(): ?array
    {
        return $this->category()->branchIds();
    }

    protected function filterCategories(): Collection
    {
        return $this->category()->children;
    }

    protected function composePage(View $view): void
    {
        $category = $this->category();

        $view->with('category', $category)
            ->title($category->seoTitle())
            ->layoutData(['description' => $category->seoDescription(), 'record' => $category]);
    }
}; ?>

<div>
    @php
        $trail = [['label' => 'Sản phẩm', 'url' => route('products.index')]];

        foreach ($category->ancestors() as $ancestor) {
            $trail[] = ['label' => $ancestor->name, 'url' => $ancestor->publicPath()];
        }

        $trail[] = ['label' => $category->name];
    @endphp

    <x-site.breadcrumb :items="$trail" class="mb-4" />

    <h1 class="text-2xl font-bold">{{ $category->name }}</h1>

    @if ($term !== '')
        <p class="mt-1 text-muted-foreground">Kết quả cho “{{ $term }}”</p>
    @endif

    @if ($products->currentPage() === 1 && filled($category->description))
        <p class="mt-3 whitespace-pre-line">{{ $category->description }}</p>
    @endif

    <div class="mt-4">
        <x-site.product-listing
            :$products
            :$filters
            :$sort
            :all-products-url="route('products.index').$queryString"
            :query-string="$queryString"
            :first-page-url="$firstPageUrl"
            :tel-url="$telUrl"
            :$hotline
        />
    </div>
</div>
