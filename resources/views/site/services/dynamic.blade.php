@extends('layouts.master')

@section('content')
    <x-hero :eyebrow="$service->eyebrow" :title="$service->title" :lead="$service->highlight ?: $service->description" :image="$service->image ? $service->cover : null" :image-alt="$service->title" :object="$service->object_name">
        <a class="btn btn-primary" href="#lien-he-dich-vu">Nhận tư vấn <x-icon name="arrow-right" /></a>
    </x-hero>

    <div class="section">
        <div class="container service-layout">
            <x-service.aside :price="$service->price_label" fact-label="Thời gian dự kiến" :fact="$service->timeline_label" :cta="$service->cta_label" />

            <article class="service-main">
                @if ($service->description && $service->highlight)
                    <p class="lead-text">{{ $service->description }}</p>
                @endif
                @if ($service->content)
                    <div class="prose">{!! $service->body_html !!}</div>
                @else
                    <p class="empty-state">Nội dung chi tiết đang được cập nhật. Vui lòng gọi hotline hoặc để lại số điện thoại để được tư vấn trực tiếp.</p>
                @endif
            </article>
        </div>
    </div>

    @include('site.services._plans')

    <x-project-showcase :projects="$showcase['projects']" :linked="$showcase['linked']" />

    @include('site.services._related')

    <x-lead-section id="lien-he-dich-vu" :title="'Trao đổi về '.$service->title" text="Để lại thông tin, chúng tôi liên hệ tư vấn miễn phí, đề xuất giải pháp và gửi báo giá chi tiết." :need="$service->title" />
@endsection
