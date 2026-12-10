<?php

namespace App\Livewire;

use App\Models\Category;
use App\Models\Product;
use App\Models\Setting;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Arr;
use Illuminate\View\View;
use Livewire\Attributes\Url;
use Livewire\Volt\Component;
use Livewire\WithPagination;

/**
 * A full page component listing published products, with search, sorting and pages kept in the address.
 */
abstract class ProductListComponent extends Component
{
    use WithPagination;

    private const int PER_PAGE = 12;

    #[Url(except: '')]
    public string $q = '';

    #[Url(except: 'newest')]
    public string $sort = 'newest';

    /**
     * The address of this page without any query string.
     */
    abstract protected function listUrl(): string;

    /**
     * The categories the list is limited to, or null for every product.
     *
     * @return list<int>|null
     */
    abstract protected function categoryIds(): ?array;

    /**
     * The categories offered as filters.
     *
     * @return Collection<int, Category>
     */
    abstract protected function filterCategories(): Collection;

    /**
     * Give the view its title, meta tags and the data only this page has.
     */
    abstract protected function composePage(View $view): void;

    public function updatedSort(): void
    {
        $this->resetPage();
    }

    public function rendering(View $view): void
    {
        $this->sort = $this->sort === 'name' ? 'name' : 'newest';

        $term = trim(mb_substr($this->q, 0, Product::SEARCH_LENGTH));
        // What stays in the address besides the page number; defaults are left out.
        $query = array_filter(['q' => $term, 'sort' => $this->sort === 'newest' ? '' : $this->sort], filled(...));
        $queryString = $query === [] ? '' : '?'.Arr::query($query);

        $categoryIds = $this->categoryIds();

        $products = Product::query()
            ->published()
            ->matching($term)
            ->when($categoryIds !== null, fn (Builder $builder): Builder => $builder->whereIn('category_id', $categoryIds ?? []))
            ->when(
                $this->sort === 'name',
                fn (Builder $builder): Builder => $builder->orderBy('name')->orderBy('id'),
                fn (Builder $builder): Builder => $builder->newest(),
            )
            ->with('media')
            ->paginate(self::PER_PAGE)
            // The default path is relative to the Livewire request once the component updates.
            ->withPath($this->listUrl())
            ->appends($query);

        $view->with([
            'products' => $products,
            'term' => $term,
            'filters' => $this->filterCategories(),
            'queryString' => $queryString,
            'firstPageUrl' => $this->listUrl().$queryString,
            'telUrl' => Setting::telUrl(),
            'hotline' => Setting::valueOf('hotline'),
        ]);

        $view->layoutData([
            'pageNumber' => $products->currentPage(),
            'robots' => match (true) {
                $products->currentPage() > $products->lastPage() => 'noindex',
                // Search results are for the visitor who asked, not for search engines.
                $term !== '' => 'noindex, follow',
                default => null,
            },
        ]);

        $this->composePage($view);
    }
}
