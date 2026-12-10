@props(['categories'])

<ul {{ $attributes }}>
    @foreach ($categories as $category)
        <li>
            <x-site.menu-link :url="$category->publicPath()" class="block rounded px-3 py-2 hover:bg-brand-soft">
                {{ $category->name }}
            </x-site.menu-link>

            @if ($category->children->isNotEmpty())
                <x-site.category-list :categories="$category->children" class="ml-3 border-l border-gray-200 pl-2" />
            @endif
        </li>
    @endforeach
</ul>
