{{-- Needs the post's media loaded. The title is the only link; it stretches over the whole card. Pass lazy as false for a card on the first screen. --}}
@props(['post', 'heading' => 'h2', 'lazy' => true])

@php($image = $post->getFirstMedia('cover'))

<article {{ $attributes->class(['card relative h-full has-[a:focus-visible]:ring-3 has-[a:focus-visible]:ring-ring', 'pt-0' => $image === null]) }} data-size="sm">
    @if ($image)
        <img
            src="{{ $image->getUrl('thumb') }}"
            srcset="{{ $image->getUrl('thumb') }} 400w, {{ $image->getUrl('medium') }} 800w"
            sizes="(min-width: 48rem) 22rem, 100vw"
            alt="{{ $post->title }}"
            width="800"
            height="450"
            @if ($lazy) loading="lazy" @endif
            class="aspect-video w-full bg-muted object-cover"
        >
    @else
        <div class="flex aspect-video w-full items-center justify-center bg-muted text-muted-foreground" aria-hidden="true">
            <x-heroicon-o-newspaper class="size-12" />
        </div>
    @endif

    <section class="flex flex-col gap-2">
        <{{ $heading }} class="font-medium">
            <a href="{{ $post->publicPath() }}" class="outline-none after:absolute after:inset-0">{{ $post->title }}</a>
        </{{ $heading }}>
        <p class="line-clamp-3 text-muted-foreground">{{ filled($post->excerpt) ? $post->excerpt : $post->seoDescription() }}</p>

        @if ($post->published_at)
            <time datetime="{{ $post->published_at->toDateString() }}" class="text-xs text-muted-foreground">{{ $post->published_at->format('d/m/Y') }}</time>
        @endif
    </section>
</article>
