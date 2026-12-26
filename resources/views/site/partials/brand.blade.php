{{-- On a night background: the logo made for it (admin → Cài đặt), else the usual one turned white. --}}
@php($white = site_logo('white'))
@php($logo = $white ?? site_logo())
<a aria-label="{{ site_config('name') }} - Trang chủ" @class(['brand', 'brand--whiten' => ! $white]) href="{{ route('home') }}">
    @if ($logo)
        <x-img :src="app(\App\Domain\Media\Actions\BuildResponsiveImage::class)->execute($logo, [230, 460], quality: 90)" sizes="230px" class="brand__logo" :alt="site_config('name')" width="230" :height="(int) round(230 * ($logo->height ?: 1) / ($logo->width ?: 3))" />
    @else
        <span class="brand__name">WEBAPP <b>BẮC NINH</b></span>
        <span class="brand__tagline"><i></i>WEBSITE - PHẦN MỀM - VẬN HÀNH SỐ<i></i></span>
    @endif
</a>
