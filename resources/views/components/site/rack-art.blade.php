{{-- A pallet rack with its boxes, drawn in the site's colours. Decoration only, so it is hidden from screen readers. --}}
<svg viewBox="0 0 200 320" aria-hidden="true" focusable="false" {{ $attributes->class('pointer-events-none select-none') }}>
    {{-- Boxes and the pallets under them. --}}
    <g class="fill-primary/45">
        <path d="M30 52h30v34H30zM64 62h28v24H64zM116 44h42v42h-42z" />
        <path d="M30 130h44v36H30zM118 140h26v26h-26zM148 126h32v40h-32z" />
        <path d="M32 214h28v32H32zM66 206h28v40H66zM124 218h48v28h-48z" />
        <path d="M28 276h60v36H28zM116 268h30v44h-30zM150 282h30v30h-30z" />
    </g>
    <g class="fill-highlight">
        <path d="M43 52h4v14h-4zM135 44h4v14h-4zM50 130h4v14h-4zM162 126h4v14h-4zM78 206h4v14h-4zM56 276h4v14h-4zM129 268h4v14h-4z" />
    </g>
    <g class="fill-primary">
        <path d="M28 86h66v4H28zM114 86h66v4h-66zM28 166h66v4H28zM114 166h66v4h-66zM28 246h66v4H28zM114 246h66v4h-66z" />

        {{-- Uprights and their feet. --}}
        <path d="M14 16h9v298h-9zM98 16h9v298h-9zM182 16h9v298h-9zM9 314h19v5H9zM93 314h19v5H93zM177 314h19v5h-19z" />
    </g>

    {{-- Beams. --}}
    <path class="fill-highlight" d="M12 90h181v9H12zM12 170h181v9H12zM12 250h181v9H12z" />

    {{-- The slots the beams hook into. --}}
    <path class="stroke-card" fill="none" stroke-width="2" stroke-dasharray="4 8" d="M18.500 20v290M102.500 20v290M186.500 20v290" />
</svg>
