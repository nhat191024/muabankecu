{{-- Text from the editor. Its pictures sit below the page's own, so they load when scrolled to. --}}
@props(['html'])

<div {{ $attributes->class('typeset') }}>{!! str_replace('<img ', '<img loading="lazy" ', (string) $html) !!}</div>
