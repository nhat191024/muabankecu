{{-- Needs the product's media loaded. Without JavaScript a thumbnail opens the large image. --}}
@props(['product'])

@php($images = $product->getMedia('images')->values())

<div {{ $attributes->merge(['class' => 'flex min-w-0 flex-col gap-3']) }} x-data="{ active: 0 }">
    @if ($images->isEmpty())
        <div class="flex aspect-square w-full items-center justify-center rounded-xl bg-muted text-muted-foreground" aria-hidden="true">
            <x-heroicon-o-photo class="size-16" />
        </div>
    @else
        <img
            x-ref="main"
            src="{{ $images->first()->getUrl('large') }}"
            alt="{{ $product->name }}"
            width="1600"
            height="1600"
            fetchpriority="high"
            class="aspect-square w-full rounded-xl bg-muted object-contain"
        >

        @if ($images->count() > 1)
            <ul class="flex gap-2 overflow-x-auto p-1">
                @foreach ($images as $image)
                    @php($label = $loop->first ? $product->name : $product->name.' - ảnh '.$loop->iteration)
                    <li class="shrink-0">
                        <a
                            href="{{ $image->getUrl('large') }}"
                            data-alt="{{ $label }}"
                            x-on:click.prevent="active = {{ $loop->index }}; $refs.main.src = $el.href; $refs.main.alt = $el.dataset.alt"
                            x-bind:aria-current="active === {{ $loop->index }} ? 'true' : null"
                            @if ($loop->first) aria-current="true" @endif
                            class="block rounded-md border-2 border-transparent aria-[current=true]:border-primary"
                        >
                            <img src="{{ $image->getUrl('thumb') }}" alt="{{ $label }}" width="80" height="80" loading="lazy" class="size-20 rounded-sm bg-muted object-contain">
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    @endif
</div>
