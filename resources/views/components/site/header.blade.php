<header
    x-data="{ drawer: false }"
    x-on:keydown.escape.window="drawer = false"
    x-on:resize.window="if (window.matchMedia('(min-width: 64rem)').matches) drawer = false"
    class="border-b bg-background"
>
    @if (filled($address) || filled($email))
        <div class="hidden border-b bg-muted text-sm text-muted-foreground md:block">
            <div class="mx-auto flex max-w-6xl items-center justify-between gap-4 px-4 py-1.5">
                <p class="flex min-w-0 items-center gap-1.5">
                    @if (filled($address))
                        <x-heroicon-m-map-pin class="size-4 shrink-0" aria-hidden="true" />
                        <span class="truncate">{{ $address }}</span>
                    @endif
                </p>

                @if (filled($email))
                    <a href="mailto:{{ $email }}" class="flex shrink-0 items-center gap-1.5 hover:text-primary">
                        <x-heroicon-m-envelope class="size-4" aria-hidden="true" />
                        {{ $email }}
                    </a>
                @endif
            </div>
        </div>
    @endif

    <div class="mx-auto flex max-w-6xl flex-wrap items-center gap-3 px-4 py-3">
        @if ($menu->isNotEmpty() || $categories->isNotEmpty())
            <button
                type="button"
                x-on:click="drawer = true"
                x-bind:aria-expanded="drawer"
                aria-expanded="false"
                aria-controls="mobile-menu"
                aria-label="Mở menu"
                class="btn -ml-2 size-11 lg:hidden"
                data-variant="ghost"
                data-size="icon"
            >
                <x-heroicon-o-bars-3 class="size-6" aria-hidden="true" />
            </button>
        @endif

        <a href="{{ route('home') }}" class="flex items-center text-xl font-bold text-primary">
            @if ($logoUrl)
                <img src="{{ $logoUrl }}" alt="{{ $siteName }}" {{ new \Illuminate\View\ComponentAttributeBag($logoSize) }} class="h-10 w-auto">
            @else
                {{ $siteName }}
            @endif
        </a>

        <x-site.search-form class="order-last w-full lg:order-none lg:ml-6 lg:w-auto lg:flex-1" />

        <div class="ml-auto flex items-center gap-2">
            @if ($telUrl)
                <a
                    href="{{ $telUrl }}"
                    data-track="call"
                    aria-label="Gọi {{ $hotline }}"
                    class="btn h-11 gap-2 px-2"
                    data-variant="ghost"
                >
                    <span class="flex size-9 items-center justify-center rounded-full bg-highlight text-highlight-foreground">
                        <x-heroicon-o-phone class="size-5" aria-hidden="true" />
                    </span>
                    <span class="hidden flex-col items-start leading-tight sm:flex">
                        <span class="text-xs font-normal text-muted-foreground">Hotline mua hàng</span>
                        <span class="text-base font-bold text-primary">{{ $hotline }}</span>
                    </span>
                </a>
            @endif

            @if ($zaloUrl)
                <a
                    href="{{ $zaloUrl }}"
                    rel="noopener"
                    data-track="zalo"
                    class="btn h-11 border-primary px-3 font-semibold text-primary"
                    data-variant="outline"
                >
                    Zalo
                </a>
            @endif
        </div>
    </div>

    <x-site.main-menu :menu="$menu" :categories="$categories" />
    <div class="hazard-stripe" aria-hidden="true"></div>
    <x-site.mobile-menu :menu="$menu" :categories="$categories" />
</header>
