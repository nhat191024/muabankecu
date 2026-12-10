{{-- Needs each banner's media loaded. It scrolls by swiping; the buttons only add to that, and nothing moves by itself. --}}
@props(['banners', 'siteName'])

<div
    role="region"
    aria-label="Banner"
    class="relative"
    x-data="{
        move(step) {
            const track = this.$refs.track
            const last = track.children.length - 1
            let index = Math.round(track.scrollLeft / track.clientWidth) + step
            index = index < 0 ? last : index > last ? 0 : index
            track.scrollTo({ left: index * track.clientWidth, behavior: 'smooth' })
        },
    }"
>
    <ul x-ref="track" class="flex snap-x snap-mandatory overflow-x-auto rounded-xl [scrollbar-width:none]">
        @foreach ($banners as $banner)
            @php($image = $banner->getFirstMedia('image'))

            <li class="relative aspect-video w-full shrink-0 snap-center bg-muted lg:aspect-[21/9]">
                <img
                    src="{{ $image->getUrl('large') }}"
                    srcset="{{ $image->getUrl('medium') }} 800w, {{ $image->getUrl('large') }} 1600w"
                    sizes="(min-width: 72rem) 70rem, 100vw"
                    alt="{{ filled($banner->title) ? $banner->title : $siteName }}"
                    width="1600"
                    height="700"
                    @if ($loop->first) fetchpriority="high" @else loading="lazy" @endif
                    class="size-full object-cover"
                >

                @if (filled($banner->title))
                    <p aria-hidden="true" class="absolute inset-x-0 bottom-0 bg-linear-to-t from-black/75 to-transparent px-4 pt-8 pb-3 font-semibold text-white lg:text-xl">{{ $banner->title }}</p>
                @endif

                @if (filled($banner->link_url))
                    <x-site.menu-link :url="$banner->link_url" class="absolute inset-0">
                        <span class="sr-only">{{ filled($banner->title) ? $banner->title : $siteName }}</span>
                    </x-site.menu-link>
                @endif
            </li>
        @endforeach
    </ul>

    @if ($banners->count() > 1)
        <button type="button" x-on:click="move(-1)" aria-label="Banner trước" class="btn absolute top-1/2 left-2 size-11 -translate-y-1/2 rounded-full" data-variant="secondary" data-size="icon">
            <x-heroicon-m-chevron-left aria-hidden="true" />
        </button>
        <button type="button" x-on:click="move(1)" aria-label="Banner sau" class="btn absolute top-1/2 right-2 size-11 -translate-y-1/2 rounded-full" data-variant="secondary" data-size="icon">
            <x-heroicon-m-chevron-right aria-hidden="true" />
        </button>
    @endif
</div>
