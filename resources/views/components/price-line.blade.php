{{-- One row of .price-lines: a link, or a button that opens the consult dialog for this row when there is no address. --}}
@props(['title', 'icon' => 'layers', 'text' => null, 'price' => null, 'href' => null])
@if ($href)
    <a {{ $attributes->class('price-line') }} href="{{ $href }}">
@else
    <button {{ $attributes->class('price-line') }} type="button" data-bs-toggle="modal" data-bs-target="#consult-modal" data-consult-need="{{ $title }}">
@endif
    <x-icon :name="$icon" />
    <span>
        <strong class="price-line__title">{{ $title }}</strong>
        @if ($text)
            <span class="price-line__text">{{ $text }}</span>
        @endif
    </span>
    <span class="price-line__price">{{ $price }}</span>
    <x-icon :name="$href ? 'arrow-right' : 'message-circle-more'" />
@if ($href)
    </a>
@else
    </button>
@endif
