@props(['menu', 'categories'])

@if ($menu->isNotEmpty() || $categories->isNotEmpty())
    <nav aria-label="Menu chính" class="hidden bg-primary text-primary-foreground lg:block">
        <ul class="mx-auto flex max-w-6xl flex-wrap items-center gap-1 px-4">
            @if ($categories->isNotEmpty())
                <li
                    class="relative my-1 mr-2"
                    x-data="{ open: false }"
                    x-on:click.outside="open = false"
                    x-on:keydown.escape="open = false; $refs.toggle.focus()"
                    x-on:focusout="if (! $el.contains($event.relatedTarget)) open = false"
                >
                    <button
                        type="button"
                        x-ref="toggle"
                        x-on:click="open = ! open"
                        x-bind:aria-expanded="open"
                        aria-expanded="false"
                        aria-controls="category-menu"
                        class="btn h-11 w-64 justify-start gap-2 bg-highlight px-4 text-base font-semibold text-highlight-foreground hover:bg-highlight/85 hover:text-highlight-foreground"
                        data-variant="secondary"
                    >
                        <x-heroicon-o-squares-2x2 class="size-5" aria-hidden="true" />
                        Danh mục sản phẩm
                    </button>
                    <div
                        id="category-menu"
                        {{-- Focusable, so a click on its padding does not count as leaving the menu. --}}
                        tabindex="-1"
                        x-show="open"
                        x-cloak
                        class="absolute top-full left-0 z-30 max-h-[70vh] w-72 overflow-y-auto rounded-md border bg-popover p-1 text-popover-foreground shadow-md"
                    >
                        <x-site.category-list :categories="$categories" />
                    </div>
                </li>
            @endif

            @foreach ($menu as $item)
                @if ($item->children->isEmpty())
                    <li>
                        <x-site.menu-link :url="$item->url" class="flex h-11 items-center px-3 font-medium hover:bg-black/15 aria-[current=page]:bg-black/20">
                            {{ $item->label }}
                        </x-site.menu-link>
                    </li>
                @else
                    {{-- A mouse opens on hover; the arrow button serves touch and keyboard. --}}
                    <li
                        class="relative flex items-center"
                        x-data="{ open: false }"
                        x-on:pointerenter="if ($event.pointerType === 'mouse') open = true"
                        x-on:pointerleave="if ($event.pointerType === 'mouse') open = false"
                        x-on:click.outside="open = false"
                        x-on:keydown.escape="open = false; $refs.toggle.focus()"
                        x-on:focusout="if (! $el.contains($event.relatedTarget)) open = false"
                    >
                        <x-site.menu-link :url="$item->url" class="flex h-11 items-center pl-3 font-medium hover:underline">
                            {{ $item->label }}
                        </x-site.menu-link>
                        <button
                            type="button"
                            x-ref="toggle"
                            x-on:click="open = $event.pointerType === 'mouse' ? true : ! open"
                            x-bind:aria-expanded="open"
                            aria-expanded="false"
                            aria-controls="submenu-{{ $item->id }}"
                            aria-label="Mở mục con của {{ $item->label }}"
                            class="btn h-11 w-8 hover:bg-black/15 hover:text-primary-foreground"
                            data-variant="ghost"
                            data-size="icon"
                        >
                            <x-heroicon-m-chevron-down class="size-4" aria-hidden="true" />
                        </button>
                        <ul
                            id="submenu-{{ $item->id }}"
                            {{-- Focusable, so a click on its padding does not count as leaving the menu. --}}
                            tabindex="-1"
                            x-show="open"
                            x-cloak
                            class="absolute top-full left-0 z-30 min-w-56 rounded-md border bg-popover p-1 text-popover-foreground shadow-md"
                        >
                            @foreach ($item->children as $child)
                                <li>
                                    <x-site.menu-link :url="$child->url" class="block rounded-sm px-3 py-2 hover:bg-accent">
                                        {{ $child->label }}
                                    </x-site.menu-link>
                                </li>
                            @endforeach
                        </ul>
                    </li>
                @endif
            @endforeach
        </ul>
    </nav>
@endif
