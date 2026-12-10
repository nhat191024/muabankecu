<div {{ $attributes->merge(['class' => 'flex flex-wrap gap-2']) }}>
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
