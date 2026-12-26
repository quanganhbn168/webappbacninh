{{-- A plan inside .plans. Its button opens the consult dialog, or goes to the form of the page ("anchor"). --}}
@props(['plan', 'anchor' => null, 'details' => false])
@php($button = ['btn', 'mt-auto', $plan->is_featured ? 'btn-primary' : 'btn-outline-primary'])
<article {{ $attributes->class(['price-card', 'is-featured' => $plan->is_featured]) }} id="goi-{{ $plan->id }}">
    @if ($plan->is_featured)
        <span class="price-card__badge">{{ $plan->badge ?: 'Phổ biến nhất' }}</span>
    @endif
    <h3>{{ $plan->name }}</h3>
    @if ($plan->summary)
        <p class="price-card__summary">{{ $plan->summary }}</p>
    @endif
    <p class="price-card__price">
        @if ($plan->price_prefix)<small>{{ $plan->price_prefix }}</small>@endif {{ $plan->price }}@if ($plan->price_suffix)<small>{{ $plan->price_suffix }}</small>@endif
    </p>
    @if ($plan->features)
        <ul class="check-list">
            @foreach ($plan->features as $feature)
                <li>{{ $feature }}</li>
            @endforeach
        </ul>
    @endif
    @if ($anchor)
        <a @class($button) href="{{ $anchor }}">{{ $plan->cta_label ?: 'Nhận báo giá' }}</a>
    @else
        <button type="button" @class($button) data-bs-toggle="modal" data-bs-target="#consult-modal" data-consult-need="{{ $plan->name }}">{{ $plan->cta_label ?: 'Nhận tư vấn' }}</button>
    @endif
    {{-- A group switched off as a price page has nowhere to go to. --}}
    @if ($details && $plan->group?->is_tab)
        <a class="link-arrow price-card__details" href="{{ $plan->group->url }}">Xem chi tiết <span class="visually-hidden">{{ $plan->name }}</span><x-icon name="arrow-right" /></a>
    @endif
</article>
