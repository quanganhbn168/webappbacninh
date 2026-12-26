{{--
    Page hero. On a fixed page every text comes from its admin record (Trang → Banner đầu trang);
    pages made from a record (a service, a category) pass their own. On the right: the picture
    chosen in the admin, else what the view puts in the aside, else its object (<x-object>).
--}}
@props([
    'eyebrow' => null,
    'title' => null,
    'highlight' => null,
    'lead' => null,
    'image' => null,
    'imageAlt' => '',
    'object' => null,
    'breadcrumbs' => null,
])
@php
    $banner = $seoPage ?? null;
    $eyebrow = $banner?->banner_eyebrow ?: $eyebrow;
    $title = $banner?->banner_title ?: ($title ?: $banner?->title);
    $highlight = $banner?->banner_title ? $banner->banner_highlight : $highlight;
    $lead = $banner?->banner_subtitle ?: $lead;
    $image = $banner?->bannerImage
        ? app(\App\Domain\Media\Actions\BuildResponsiveImage::class)->execute($banner->bannerImage, [480, 800, 1200])
        : $image;
    $breadcrumbs ??= $pageBreadcrumbs ?? [];
    $hasAside = ! $image && isset($aside) && $aside->isNotEmpty();
@endphp
<section {{ $attributes->class(['page-hero', 'page-hero--text' => ! $image && ! $hasAside && ! $object]) }}>
    <div class="container">
        <div class="page-hero__grid">
            <div class="page-hero__copy">
                <x-breadcrumbs :items="$breadcrumbs" />
                @if ($eyebrow)
                    <p class="eyebrow">{{ $eyebrow }}</p>
                @endif
                <h1>{{ $title }}@if ($highlight) <span class="page-hero__highlight">{{ $highlight }}</span>@endif</h1>
                @if ($lead)
                    <p class="page-hero__lead">{{ $lead }}</p>
                @endif
                @if ($slot->isNotEmpty())
                    <div class="btn-row">{{ $slot }}</div>
                @endif
                {{ $meta ?? '' }}
            </div>
            @if ($hasAside)
                <div class="page-hero__aside">{{ $aside }}</div>
            @elseif ($image)
                <div class="page-hero__art">
                    <x-img :src="$image" sizes="(min-width: 992px) 45vw, 100vw" :alt="$imageAlt" width="1200" height="750" fetchpriority="high" decoding="async" />
                </div>
            @elseif ($object)
                <div class="page-hero__art page-hero__art--object" aria-hidden="true">
                    <x-object :name="$object" fetchpriority="high" />
                </div>
            @endif
        </div>
    </div>
    {{ $after ?? '' }}
</section>
