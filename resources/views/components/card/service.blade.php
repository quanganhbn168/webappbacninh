{{-- One service on the services page: picture, short name, one line and the starting price. --}}
@props(['image', 'title', 'href', 'text' => null, 'price' => null])
<article {{ $attributes->class(['media-card', 'service-card']) }}>
    <div class="media-card__image ratio-card">
        <x-img :src="$image" sizes="(min-width: 992px) 33vw, (min-width: 576px) 50vw, 100vw" class="w-100 h-100 object-fit-cover" alt="" width="640" height="400" loading="lazy" decoding="async" />
    </div>
    <div class="media-card__body">
        <h3 class="media-card__title"><a href="{{ $href }}">{{ $title }}</a></h3>
        @if ($text)
            <p>{{ $text }}</p>
        @endif
        <div class="service-card__foot mt-auto">
            <span class="link-arrow" aria-hidden="true">Xem chi tiết <x-icon name="arrow-right" /></span>
            @if ($price)<strong>{{ $price }}</strong>@endif
        </div>
    </div>
</article>
