@extends('layouts.master')

@section('content')
    <x-hero :eyebrow="$service->eyebrow" :title="$service->title" :lead="$service->highlight ?: $service->description" :image="$service->cover" :image-alt="$service->title">
        <a class="btn btn-primary" href="#lien-he-dich-vu">Nhận tư vấn <x-icon name="arrow-right" /></a>
    </x-hero>

    <div class="section">
        <div class="container service-layout">
            <x-service.aside :price="$service->price_label" fact-label="Thời gian dự kiến" :fact="$service->timeline_label" :cta="$service->cta_label" />

            <article class="service-main">
                <p class="eyebrow">Giới thiệu dịch vụ</p>
                <h2>{{ $service->title }}</h2>
                @if ($service->description)
                    <p class="lead-text">{{ $service->description }}</p>
                @endif
                @if ($service->content)
                    <div class="prose">{!! str($service->content)->sanitizeHtml() !!}</div>
                @else
                    <p class="empty-state">Nội dung chi tiết đang được cập nhật. Liên hệ để nhận tư vấn theo nhu cầu của anh/chị.</p>
                @endif
            </article>
        </div>
    </div>

    <x-project-showcase :projects="$showcase['projects']" :linked="$showcase['linked']" class="section--soft" />

    <x-lead-section id="lien-he-dich-vu" :title="'Trao đổi về '.$service->title" text="Gửi nhu cầu, mục tiêu và thông tin hiện có. WebApp Bắc Ninh sẽ tư vấn phạm vi phù hợp." :need="$service->title" />
@endsection
