<a
    href="{{ $url }}"
    @if ($current) aria-current="page" @endif
    @if ($external) rel="noopener" @endif
    {{ $attributes->merge(['class' => 'aria-[current=page]:font-semibold aria-[current=page]:text-primary']) }}
>{{ $slot }}</a>
