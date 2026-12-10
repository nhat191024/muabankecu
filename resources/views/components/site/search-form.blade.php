<form action="{{ route('products.index') }}" method="get" role="search" {{ $attributes->merge(['class' => 'flex']) }}>
    <label for="site-search" class="sr-only">Tìm sản phẩm</label>
    <input
        id="site-search"
        type="search"
        name="q"
        value="{{ is_string(request('q')) ? request('q') : '' }}"
        maxlength="100"
        placeholder="Tìm sản phẩm..."
        class="h-11 min-w-0 flex-1 rounded-l-lg border border-r-0 border-gray-300 px-3 text-base focus:border-brand focus:outline-2 focus:outline-brand"
    >
    <button type="submit" aria-label="Tìm kiếm" class="flex h-11 w-12 items-center justify-center rounded-r-lg bg-brand text-white hover:bg-brand-strong">
        <x-heroicon-o-magnifying-glass class="size-5" aria-hidden="true" />
    </button>
</form>
