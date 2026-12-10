{{-- Items are the trail after the home page, as ['label' => ..., 'url' => ...]. --}}
@props(['items'])

<nav aria-label="Breadcrumb" {{ $attributes->merge(['class' => 'breadcrumb']) }}>
    <ol>
        <li><a href="{{ route('home') }}">Trang chủ</a></li>

        @foreach ($items as $item)
            <li aria-hidden="true"><x-heroicon-m-chevron-right /></li>
            <li>
                @if ($loop->last)
                    <span aria-current="page">{{ $item['label'] }}</span>
                @else
                    <a href="{{ $item['url'] }}">{{ $item['label'] }}</a>
                @endif
            </li>
        @endforeach
    </ol>
</nav>

<x-site.json-ld :data="\App\Services\StructuredData::breadcrumbs($items)" />
