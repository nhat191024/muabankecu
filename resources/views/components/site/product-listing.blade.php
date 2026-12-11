{{-- The category filter, sort box, grid and page links shared by the product list pages. --}}
@props(['products', 'filters', 'sort', 'allProductsUrl' => null, 'queryString', 'firstPageUrl', 'telUrl', 'hotline'])

<div class="flex items-start gap-4">
    <x-site.category-sidebar class="w-64 shrink-0" />

<div data-results class="panel flex min-w-0 flex-1 scroll-mt-4 flex-col gap-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        @if ($filters->isNotEmpty() || $allProductsUrl)
            <nav aria-label="Lọc theo danh mục">
                <ul class="flex flex-wrap gap-2">
                    @if ($allProductsUrl)
                        <li><a href="{{ $allProductsUrl }}" class="btn h-11 px-4" data-variant="secondary">Tất cả sản phẩm</a></li>
                    @endif

                    @foreach ($filters as $category)
                        <li wire:key="filter-{{ $category->id }}">
                            <a href="{{ $category->publicPath() }}{{ $queryString }}" class="btn h-11 px-4" data-variant="outline">{{ $category->name }}</a>
                        </li>
                    @endforeach
                </ul>
            </nav>
        @endif

        <div class="ml-auto flex items-center gap-2">
            <label for="product-sort" class="text-sm text-muted-foreground">Sắp xếp</label>
            <select id="product-sort" wire:model.live="sort" class="select h-11">
                <option value="newest" @selected($sort === 'newest')>Mới nhất</option>
                <option value="name" @selected($sort === 'name')>Tên A–Z</option>
            </select>
        </div>
    </div>

    @if ($products->isEmpty())
        <div class="empty border">
            <header>
                <h2>Không có sản phẩm nào</h2>
                <p>Bạn thử từ khóa khác hoặc xem toàn bộ sản phẩm.</p>
            </header>
            <section>
                <a href="{{ route('products.index') }}" class="btn h-11 px-4">Xem tất cả sản phẩm</a>

                @if ($telUrl)
                    <p>Hoặc gọi <a href="{{ $telUrl }}" data-track="call" class="font-semibold underline underline-offset-4">{{ $hotline }}</a> để được tư vấn.</p>
                @endif
            </section>
        </div>
    @else
        <ul class="grid grid-cols-2 gap-3 md:grid-cols-3 md:gap-4" wire:loading.class="opacity-50">
            @foreach ($products as $product)
                <li wire:key="product-{{ $product->id }}">
                    <x-site.product-card :product="$product" :lazy="$loop->index >= 4" />
                </li>
            @endforeach
        </ul>
    @endif

    {{ $products->onEachSide(1)->links('components.site.pagination', ['firstPageUrl' => $firstPageUrl]) }}
</div>
</div>
