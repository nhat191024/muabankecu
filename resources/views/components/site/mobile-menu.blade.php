@props(['menu', 'categories'])

@if ($menu->isNotEmpty() || $categories->isNotEmpty())
    <div x-show="drawer" x-cloak class="fixed inset-0 z-50 lg:hidden">
        <div class="absolute inset-0 bg-black/50" x-on:click="drawer = false" aria-hidden="true"></div>

        <div
            id="mobile-menu"
            role="dialog"
            aria-modal="true"
            aria-label="Menu"
            x-trap.noscroll="drawer"
            class="absolute inset-y-0 left-0 flex w-80 max-w-[85vw] flex-col gap-4 overflow-y-auto bg-white p-4"
        >
            <button
                type="button"
                x-on:click="drawer = false"
                aria-label="Đóng menu"
                class="flex size-11 shrink-0 items-center justify-center self-end rounded-lg hover:bg-brand-soft"
            >
                <x-heroicon-o-x-mark class="size-6" aria-hidden="true" />
            </button>

            @if ($menu->isNotEmpty())
                <nav aria-label="Menu chính">
                    <ul>
                        @foreach ($menu as $item)
                            <li>
                                <x-site.menu-link :url="$item->url" class="block rounded px-3 py-3 font-semibold hover:bg-brand-soft">
                                    {{ $item->label }}
                                </x-site.menu-link>

                                @if ($item->children->isNotEmpty())
                                    <ul class="ml-3 border-l border-gray-200 pl-2">
                                        @foreach ($item->children as $child)
                                            <li>
                                                <x-site.menu-link :url="$child->url" class="block rounded px-3 py-3 hover:bg-brand-soft">
                                                    {{ $child->label }}
                                                </x-site.menu-link>
                                            </li>
                                        @endforeach
                                    </ul>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </nav>
            @endif

            @if ($categories->isNotEmpty())
                <nav aria-label="Danh mục sản phẩm" class="border-t border-gray-200 pt-4">
                    <p class="px-3 pb-2 text-sm font-semibold text-gray-500">Danh mục sản phẩm</p>
                    <x-site.category-list :categories="$categories" />
                </nav>
            @endif
        </div>
    </div>
@endif
