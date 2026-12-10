<div {{ $attributes->merge(['class' => 'card']) }} data-size="sm">
    <header>
        <h2>Liên hệ mua hàng</h2>
    </header>

    <section class="flex flex-col gap-3">
        @if ($telUrl || $zaloUrl)
            <div class="flex flex-wrap gap-2">
                @if ($telUrl)
                    <a href="{{ $telUrl }}" data-track="call" class="btn h-11 flex-1 gap-2 px-4 text-base font-semibold">
                        <x-heroicon-o-phone class="size-5" aria-hidden="true" />
                        Gọi ngay
                    </a>
                @endif

                @if ($zaloUrl)
                    <a href="{{ $zaloUrl }}" rel="noopener" data-track="zalo" class="btn h-11 flex-1 border-primary px-4 text-base font-semibold text-primary" data-variant="outline">
                        Nhắn Zalo
                    </a>
                @endif
            </div>
        @endif

        @if ($telUrl)
            <p>Hotline: <span class="font-semibold">{{ $hotline }}</span></p>
        @endif

        @if (filled($email))
            <p>Email: <a href="mailto:{{ $email }}" class="break-all underline underline-offset-4 hover:text-primary">{{ $email }}</a></p>
        @endif

        @if (filled($address))
            <p class="whitespace-pre-line">{{ $address }}</p>
        @endif
    </section>
</div>
