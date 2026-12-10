{{-- Items are the trail after the home page, as ['label' => ..., 'url' => ...]. --}}
@props(['items'])

<nav aria-label="Breadcrumb" {{ $attributes->merge(['class' => 'text-sm text-gray-600']) }}>
    <ol class="flex flex-wrap items-center gap-2">
        <li><a href="{{ route('home') }}" class="hover:text-brand">Trang chủ</a></li>

        @foreach ($items as $item)
            <li class="flex items-center gap-2">
                <span aria-hidden="true">/</span>

                @if ($loop->last)
                    <span aria-current="page" class="text-gray-900">{{ $item['label'] }}</span>
                @else
                    <a href="{{ $item['url'] }}" class="hover:text-brand">{{ $item['label'] }}</a>
                @endif
            </li>
        @endforeach
    </ol>
</nav>
