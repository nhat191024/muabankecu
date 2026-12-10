<div class="fixed right-4 bottom-4 z-40 flex flex-col gap-3">
    @if ($zaloUrl)
        <a
            href="{{ $zaloUrl }}"
            rel="noopener"
            data-track="zalo"
            aria-label="Chat Zalo"
            class="flex size-14 items-center justify-center rounded-full border-2 border-brand bg-white text-sm font-bold text-brand shadow-lg"
        >
            Zalo
        </a>
    @endif

    @if ($telUrl)
        <a
            href="{{ $telUrl }}"
            data-track="call"
            aria-label="Gọi hotline"
            class="flex size-14 items-center justify-center rounded-full bg-brand text-white shadow-lg hover:bg-brand-strong"
        >
            <x-heroicon-o-phone class="size-6" aria-hidden="true" />
        </a>
    @endif
</div>
