{{-- The bottom padding keeps the floating buttons off the last line. --}}
<footer class="border-t border-gray-200 bg-gray-50 pb-36">
    <div class="mx-auto grid max-w-6xl gap-8 px-4 py-8 md:grid-cols-2">
        <div class="flex flex-col gap-2">
            <p class="text-lg font-bold text-brand">{{ $siteName }}</p>

            @if (filled($address))
                <p class="whitespace-pre-line">{{ $address }}</p>
            @endif

            @if ($telUrl)
                <p>Hotline: <a href="{{ $telUrl }}" data-track="call" class="font-semibold hover:text-brand">{{ $hotline }}</a></p>
            @endif

            @if (filled($email))
                <p>Email: <a href="mailto:{{ $email }}" class="break-all hover:text-brand">{{ $email }}</a></p>
            @endif

            @if ($zaloUrl)
                <p><a href="{{ $zaloUrl }}" rel="noopener" data-track="zalo" class="font-semibold hover:text-brand">Chat qua Zalo</a></p>
            @endif
        </div>

        @if ($menu->isNotEmpty())
            <nav aria-label="Liên kết chân trang">
                <ul class="grid gap-x-6 gap-y-3 sm:grid-cols-2">
                    @foreach ($menu as $item)
                        <li>
                            <x-site.menu-link :url="$item->url" class="hover:text-brand">{{ $item->label }}</x-site.menu-link>

                            @if ($item->children->isNotEmpty())
                                <ul class="mt-2 flex flex-col gap-2 pl-3 text-sm text-gray-600">
                                    @foreach ($item->children as $child)
                                        <li>
                                            <x-site.menu-link :url="$child->url" class="hover:text-brand">{{ $child->label }}</x-site.menu-link>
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

    <p class="mx-auto max-w-6xl border-t border-gray-200 px-4 pt-4 text-sm text-gray-600">
        © {{ now()->year }} {{ $siteName }}
    </p>
</footer>
