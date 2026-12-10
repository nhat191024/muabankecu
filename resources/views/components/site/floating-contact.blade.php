<div class="fixed right-4 bottom-4 z-40 flex flex-col gap-3">
    @if ($zaloUrl)
        <a
            href="{{ $zaloUrl }}"
            rel="noopener"
            data-track="zalo"
            aria-label="Chat Zalo"
            class="btn size-14 rounded-full border-2 border-primary bg-background font-bold text-primary shadow-lg hover:bg-muted"
            data-variant="outline"
            data-size="icon-lg"
        >
            Zalo
        </a>
    @endif

    @if ($telUrl)
        <a
            href="{{ $telUrl }}"
            data-track="call"
            aria-label="Gọi hotline"
            class="btn size-14 rounded-full shadow-lg"
            data-size="icon-lg"
        >
            <x-heroicon-o-phone class="size-6" aria-hidden="true" />
        </a>
    @endif
</div>
