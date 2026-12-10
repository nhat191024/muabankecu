@props(['categories'])

<ul {{ $attributes }}>
    @foreach ($categories as $category)
        <li>
            <x-site.menu-link :url="$category->publicPath()" class="block rounded-sm px-3 py-2.5 hover:bg-accent">
                {{ $category->name }}
            </x-site.menu-link>

            @if ($category->children->isNotEmpty())
                <x-site.category-list :categories="$category->children" class="ml-3 border-l pl-2" />
            @endif
        </li>
    @endforeach
</ul>
