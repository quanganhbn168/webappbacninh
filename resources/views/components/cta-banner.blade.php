{{-- Gold band that closes a page. Pass :secondary-href="false" to hide the second button. --}}
@props(['title', 'text' => null, 'button' => 'Nhận tư vấn miễn phí', 'secondaryHref' => null, 'secondaryLabel' => 'Xem kho giao diện'])
@php($secondaryHref ??= route('themes.index'))
<section {{ $attributes->merge(['class' => 'gold-band']) }}>
    <div class="container gold-band__row">
        <div>
            <h2>{{ $title }}</h2>
            @if ($text)
                <p>{{ $text }}</p>
            @endif
        </div>
        <div class="btn-row">
            <button class="btn btn-dark" type="button" data-bs-toggle="modal" data-bs-target="#consult-modal">{{ $button }} <x-icon name="arrow-right" /></button>
            @if ($secondaryHref)
                <a class="btn btn-ghost" href="{{ $secondaryHref }}">{{ $secondaryLabel }}</a>
            @endif
        </div>
    </div>
</section>
