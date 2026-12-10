{{-- The bottom padding keeps the floating buttons off the last line. --}}
<footer class="border-t bg-muted/50 pb-36">
    <div class="mx-auto grid max-w-6xl gap-8 px-4 py-8 md:grid-cols-2">
        <div class="flex flex-col items-start">
            <p class="pb-2 text-lg font-bold text-primary">{{ $siteName }}</p>

            @if (filled($address))
                <p class="whitespace-pre-line">{{ $address }}</p>
            @endif

            @if ($telUrl)
                <p>Hotline: <a href="{{ $telUrl }}" data-track="call" class="inline-block py-2.5 font-semibold hover:text-primary">{{ $hotline }}</a></p>
            @endif

            @if (filled($email))
                <p>Email: <a href="mailto:{{ $email }}" class="inline-block py-2.5 break-all hover:text-primary">{{ $email }}</a></p>
            @endif

            @if ($zaloUrl)
                <p><a href="{{ $zaloUrl }}" rel="noopener" data-track="zalo" class="inline-block py-2.5 font-semibold hover:text-primary">Chat qua Zalo</a></p>
            @endif
        </div>

        @if ($menu->isNotEmpty())
            <nav aria-label="Liên kết chân trang">
                <ul class="grid items-start gap-x-6 sm:grid-cols-2">
                    @foreach ($menu as $item)
                        <li>
                            <x-site.menu-link :url="$item->url" class="inline-block py-2.5 hover:text-primary">{{ $item->label }}</x-site.menu-link>

                            @if ($item->children->isNotEmpty())
                                <ul class="flex flex-col pl-3 text-sm text-muted-foreground">
                                    @foreach ($item->children as $child)
                                        <li>
                                            <x-site.menu-link :url="$child->url" class="inline-block py-3 hover:text-primary">{{ $child->label }}</x-site.menu-link>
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

    <p class="mx-auto max-w-6xl border-t px-4 pt-4 text-sm text-muted-foreground">
        © {{ now()->year }} {{ $siteName }}
    </p>
</footer>
