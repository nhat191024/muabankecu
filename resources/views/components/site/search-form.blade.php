{{-- A page with a second search box gives it its own id. --}}
@props(['id' => 'site-search'])

<form action="{{ route('products.index') }}" method="get" role="search" {{ $attributes }}>
    <label for="{{ $id }}" class="sr-only">Tìm sản phẩm</label>
    {{-- The label stays outside the group, which would otherwise treat it as the first control. --}}
    <div role="group" class="button-group flex w-full">
        <input
            id="{{ $id }}"
            type="search"
            name="q"
            value="{{ is_string(request('q')) ? request('q') : '' }}"
            maxlength="100"
            placeholder="Tìm sản phẩm..."
            class="input h-11 min-w-0"
        >
        <button type="submit" aria-label="Tìm kiếm" class="btn h-11 w-12" data-size="icon">
            <x-heroicon-o-magnifying-glass class="size-5" aria-hidden="true" />
        </button>
    </div>
</form>
