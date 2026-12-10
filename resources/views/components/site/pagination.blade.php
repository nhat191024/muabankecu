{{--
    For $paginator->links() inside a Livewire component. Real links, so search engines can follow them,
    that Livewire takes over to change the page without a reload.
--}}
@if ($paginator->hasPages())
    @php
        // The first page has one address, without ?page=1.
        $pageUrl = fn (int $page): string => $page === 1 ? $firstPageUrl : $paginator->url($page);
        $scroll = "document.querySelector('[data-results]').scrollIntoView()";
    @endphp

    <nav aria-label="Phân trang" class="flex justify-center">
        <ul class="flex flex-wrap items-center justify-center gap-1">
            @if (! $paginator->onFirstPage())
                <li>
                    <a href="{{ $pageUrl($paginator->currentPage() - 1) }}" wire:click.prevent="previousPage" x-on:click="{{ $scroll }}" rel="prev" class="btn size-11" data-variant="ghost" data-size="icon" aria-label="Trang trước">
                        <x-heroicon-m-chevron-left aria-hidden="true" />
                    </a>
                </li>
            @endif

            @foreach ($elements as $element)
                @if (is_string($element))
                    <li aria-hidden="true" class="px-1 text-muted-foreground">…</li>
                @else
                    @foreach (array_keys($element) as $page)
                        <li wire:key="page-{{ $page }}">
                            <a
                                href="{{ $pageUrl($page) }}"
                                wire:click.prevent="gotoPage({{ $page }})"
                                x-on:click="{{ $scroll }}"
                                class="btn size-11"
                                data-variant="{{ $page === $paginator->currentPage() ? 'outline' : 'ghost' }}"
                                data-size="icon"
                                aria-label="Trang {{ $page }}"
                                @if ($page === $paginator->currentPage()) aria-current="page" @endif
                            >{{ $page }}</a>
                        </li>
                    @endforeach
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <li>
                    <a href="{{ $pageUrl($paginator->currentPage() + 1) }}" wire:click.prevent="nextPage" x-on:click="{{ $scroll }}" rel="next" class="btn size-11" data-variant="ghost" data-size="icon" aria-label="Trang sau">
                        <x-heroicon-m-chevron-right aria-hidden="true" />
                    </a>
                </li>
            @endif
        </ul>
    </nav>
@endif
