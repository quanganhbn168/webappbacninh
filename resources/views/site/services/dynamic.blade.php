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
                    <div class="prose">{!! str($service->content)->sanitizeHtml() !!}</div>
                @else
                    <p class="empty-state">Phần chi tiết đang được viết. Anh chị gọi hoặc để lại số, chúng tôi tư vấn trực tiếp.</p>
                @endif
            </article>
        </div>
    </div>

    <x-project-showcase :projects="$showcase['projects']" :linked="$showcase['linked']" />

    <x-lead-section id="lien-he-dich-vu" :title="'Trao đổi về '.$service->title" text="Kể việc anh chị cần và những gì đang có. Chúng tôi gọi lại, tư vấn phần nên làm và báo giá trước." :need="$service->title" />
@endsection
