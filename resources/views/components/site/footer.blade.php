{{-- The bottom padding keeps the floating buttons off the last line. --}}
<footer class="blueprint relative overflow-hidden bg-slate-900 pb-36 text-slate-300 [--blueprint-line:rgb(255_255_255/0.05)] lg:pb-8">
    <div class="hazard-stripe" aria-hidden="true"></div>
    <x-site.rack-art class="absolute right-24 bottom-0 hidden w-44 opacity-20 lg:block" />

    <div class="relative mx-auto grid max-w-6xl grid-cols-[repeat(auto-fit,minmax(min(16rem,100%),1fr))] gap-8 px-4 py-10">
        <div class="flex flex-col items-start">
            <p class="pb-3 text-lg font-bold text-highlight">{{ $siteName }}</p>

            @if (filled($address))
                <p class="whitespace-pre-line">{{ $address }}</p>
            @endif

            @if ($telUrl)
                <p>Hotline: <a href="{{ $telUrl }}" data-track="call" class="inline-block py-2.5 text-lg font-bold text-white hover:text-highlight">{{ $hotline }}</a></p>
            @endif

            @if (filled($email))
                <p>Email: <a href="mailto:{{ $email }}" class="inline-block py-2.5 break-all hover:text-white">{{ $email }}</a></p>
            @endif

            @if ($zaloUrl)
                <p><a href="{{ $zaloUrl }}" rel="noopener" data-track="zalo" class="inline-block py-2.5 font-semibold text-white hover:text-highlight">Chat qua Zalo</a></p>
            @endif
        </div>

        @if ($categories->isNotEmpty())
            <nav aria-label="Danh mục ở chân trang">
                <p class="pb-1 font-bold text-highlight">Sản phẩm</p>
                <ul>
                    @foreach ($categories as $category)
                        <li>
                            <x-site.menu-link :url="$category->publicPath()" class="inline-block py-2.5 hover:text-white">{{ $category->name }}</x-site.menu-link>
                        </li>
                    @endforeach
                </ul>
            </nav>
        @endif

        @if ($menu->isNotEmpty())
            <nav aria-label="Liên kết chân trang">
                <p class="pb-1 font-bold text-highlight">Thông tin</p>
                <ul>
                    @foreach ($menu as $item)
                        <li>
                            <x-site.menu-link :url="$item->url" class="inline-block py-2.5 hover:text-white">{{ $item->label }}</x-site.menu-link>

                            @if ($item->children->isNotEmpty())
                                <ul class="flex flex-col pl-3 text-sm text-slate-400">
                                    @foreach ($item->children as $child)
                                        <li>
                                            <x-site.menu-link :url="$child->url" class="inline-block py-3 hover:text-white">{{ $child->label }}</x-site.menu-link>
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </nav>
        @endif
    </div>

    <p class="relative mx-auto max-w-6xl border-t border-slate-700 px-4 pt-4 text-sm text-slate-400">
        © {{ now()->year }} {{ $siteName }}
    </p>
</footer>
