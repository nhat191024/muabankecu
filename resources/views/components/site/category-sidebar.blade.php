<aside aria-label="Danh mục sản phẩm" {{ $attributes->merge(['class' => 'hidden overflow-hidden rounded-xl border bg-card lg:block']) }}>
    <p class="flex items-center gap-2 bg-primary px-4 py-3 font-bold text-primary-foreground">
        <x-heroicon-o-squares-2x2 class="size-5 text-highlight" aria-hidden="true" />
        Danh mục sản phẩm
    </p>
    <x-site.category-list :categories="$categories" class="p-1" />
</aside>
