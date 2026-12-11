{{-- The top of the home page: a centred introduction, then one numbered block for each H2 of the text. --}}
@props(['title', 'html', 'telUrl', 'hotline'])

@php
    ['intro' => $intro, 'slogan' => $slogan, 'blocks' => $blocks] = \App\Services\HomeContent::split($html);
    $numerals = ['I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X'];
@endphp

<div class="flex flex-col gap-4">
    <section class="relative isolate overflow-hidden rounded-xl border border-t-4 border-t-primary bg-linear-to-br from-muted via-card to-amber-50 px-4 py-8 text-center md:px-10">
        <x-site.rack-art class="absolute bottom-0 left-4 -z-10 hidden w-32 opacity-35 xl:block" />
        <x-site.rack-art class="absolute right-4 bottom-0 -z-10 hidden w-32 -scale-x-100 opacity-35 xl:block" />

        <p class="text-xs font-bold tracking-[0.2em] text-primary uppercase">muabankecu.com</p>
        <h1 class="mt-2 text-2xl font-bold text-primary md:text-3xl">{{ $title }}</h1>

        @if ($intro !== '')
            <x-site.rich-content
                :html="$intro"
                class="mx-auto mt-3 max-w-3xl [&_h3]:before:mx-auto [&_h3]:before:mb-4 [&_h3]:before:block [&_h3]:before:h-0.5 [&_h3]:before:w-12 [&_h3]:before:bg-highlight [&_h3]:before:content-['']"
            />
        @endif

        @if ($telUrl)
            <p class="mt-3 flex flex-wrap items-center justify-center gap-x-2 text-muted-foreground">
                Liên hệ hotline:
                <a href="{{ $telUrl }}" data-track="call" class="py-1 text-2xl font-bold text-amber-700 hover:underline">{{ $hotline }}</a>
            </p>
        @endif

        @if ($slogan !== '')
            <div class="mt-3 [&_blockquote]:inline-block [&_blockquote]:rounded-full [&_blockquote]:border [&_blockquote]:border-highlight [&_blockquote]:bg-card [&_blockquote]:px-6 [&_blockquote]:py-2 [&_blockquote]:text-sm [&_blockquote]:font-bold [&_blockquote]:text-primary">
                {!! $slogan !!}
            </div>
        @endif
    </section>

    @foreach ($blocks as $block)
        <section class="panel flex flex-col gap-3 sm:flex-row sm:gap-4 md:p-6">
            <span aria-hidden="true" class="flex size-10 shrink-0 items-center justify-center rounded-md bg-primary font-bold text-primary-foreground">{{ $numerals[$loop->index] ?? $loop->iteration }}</span>

            <div class="min-w-0 flex-1">
                @if (filled($block['label']))
                    <p class="text-xs font-bold tracking-wider text-amber-700 uppercase">{{ $block['label'] }}</p>
                @endif

                <h2 class="text-lg font-bold">{{ $block['title'] }}</h2>

                {{-- A bulleted list becomes two columns of ruled lines. --}}
                <x-site.rich-content :html="$block['body']" class="mt-2 max-w-none text-muted-foreground sm:[&_ul]:grid sm:[&_ul]:grid-cols-2 sm:[&_ul]:gap-x-8 [&_ul>li]:mt-0! [&_ul>li]:border-b [&_ul>li]:py-1.5" />
            </div>
        </section>
    @endforeach
</div>
