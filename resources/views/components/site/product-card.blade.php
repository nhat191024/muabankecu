{{-- Needs the product's media loaded. The name is the only link; it stretches over the whole card. Pass lazy as false for a card on the first screen. --}}
@props(['product', 'heading' => 'h2', 'lazy' => true])

@php($image = $product->getFirstMedia('images'))

<article {{ $attributes->class(['card relative h-full has-[a:focus-visible]:ring-3 has-[a:focus-visible]:ring-ring', 'pt-0' => $image === null]) }} data-size="sm">
    @if ($image)
        <img
            src="{{ $image->getUrl('thumb') }}"
            srcset="{{ $image->getUrl('thumb') }} 400w, {{ $image->getUrl('medium') }} 800w"
            sizes="(min-width: 64rem) 17rem, 50vw"
            alt="{{ $product->name }}"
            width="400"
            height="400"
            @if ($lazy) loading="lazy" @endif
            class="aspect-square w-full bg-muted object-contain"
        >
    @else
        <div class="flex aspect-square w-full items-center justify-center bg-muted text-muted-foreground" aria-hidden="true">
            <x-heroicon-o-photo class="size-12" />
        </div>
    @endif

    <section class="flex flex-col gap-1">
        <{{ $heading }} class="font-medium">
            <a href="{{ $product->publicPath() }}" class="outline-none after:absolute after:inset-0">{{ $product->name }}</a>
        </{{ $heading }}>
        <p class="text-muted-foreground">Mã: {{ $product->code }}</p>
    </section>
</article>
