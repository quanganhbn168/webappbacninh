{{-- The summary that follows a service page: price, one key fact, how to ask, and the blocks of this page. --}}
@props(['price', 'cta', 'factLabel' => null, 'fact' => null, 'links' => []])
<aside {{ $attributes->class(['service-aside']) }}>
    <div class="service-aside__card">
        <dl class="service-aside__facts">
            <div><dt>Chi phí tham khảo</dt><dd>{{ $price }}</dd></div>
            @if ($fact)
                <div><dt>{{ $factLabel }}</dt><dd>{{ $fact }}</dd></div>
            @endif
        </dl>
        <a class="btn btn-primary w-100" href="#lien-he-dich-vu">{{ $cta }} <x-icon name="arrow-right" /></a>
        <div class="service-aside__contacts">
            <a class="btn btn-outline-light" href="tel:{{ site_config('phone_href') }}"><x-icon name="phone" />{{ site_config('phone') }}</a>
            @if (site_config('zalo'))
                <a class="btn btn-outline-light" href="{{ site_config('zalo') }}" target="_blank" rel="noopener"><x-icon name="brand-zalo" />Zalo</a>
            @endif
        </div>
    </div>
    @if (count($links) > 1)
        <nav class="service-aside__nav" aria-label="Mục trong trang">
            @foreach ($links as $id => $label)
                <a href="#{{ $id }}">{{ $label }}</a>
            @endforeach
        </nav>
    @endif
</aside>
