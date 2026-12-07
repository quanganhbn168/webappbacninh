@extends('layouts.master')

@php
    $links = array_filter([
        'phu-hop' => $service->audiences ? 'Khi nào cần' : null,
        'hang-muc' => $service->scope ? 'Hạng mục công việc' : null,
        'gia-tri' => $service->deliverables ? 'Kết quả bàn giao' : null,
        'quy-trinh' => $service->process ? 'Quy trình' : null,
        'bang-gia' => $service->plans->isNotEmpty() ? 'Bảng giá' : null,
        'du-an' => $showcase['projects']->isNotEmpty() ? 'Dự án' : null,
        'cau-hoi' => $service->faqItems() ? 'Câu hỏi' : null,
    ]);
@endphp

@section('content')
    <x-hero :eyebrow="$service->eyebrow_label" :title="$service->title" :lead="$service->description" :image="$service->cover" :image-alt="$service->title">
        <a class="btn btn-primary" href="#lien-he-dich-vu">{{ $service->cta_label }} <x-icon name="arrow-right" /></a>
        <a class="btn btn-outline-dark" href="{{ route('services.overview') }}">Các dịch vụ khác</a>
        <x-slot:meta>
            @if ($service->highlight)
                <p class="fw-semibold text-primary-emphasis mt-3 mb-0">{{ $service->highlight }}</p>
            @endif
        </x-slot:meta>
    </x-hero>

    <div class="section">
        <div class="container service-layout">
            <x-service.aside :price="$service->price_label" fact-label="Chu kỳ" :fact="$service->cadence_label" :cta="$service->cta_label" :links="$links" />

            <div class="service-main">
                @if ($service->audiences)
                    <section class="service-block service-block--box" id="phu-hop">
                        <h2>Dịch vụ này phù hợp khi</h2>
                        <ul class="check-list check-list--gold check-list--2col">@foreach ($service->audiences as $audience)<li>{{ $audience }}</li>@endforeach</ul>
                    </section>
                @endif

                @if ($service->scope)
                    <section class="service-block" id="hang-muc">
                        <p class="eyebrow">Phạm vi công việc</p>
                        <h2>Những hạng mục có thể triển khai</h2>
                        <ul class="info-list info-list--grid">
                            @foreach ($service->scope as $item)
                                <li><span class="icon-tile"><x-icon :name="$item['icon'] ?? 'check'" /></span><div><h3>{{ $item['title'] }}</h3><p>{{ $item['text'] ?? '' }}</p></div></li>
                            @endforeach
                        </ul>
                    </section>
                @endif

                @if ($service->deliverables)
                    <section class="service-block" id="gia-tri">
                        <p class="eyebrow">Kết quả bàn giao</p>
                        <h2>Không chỉ nói chung chung là “đã làm”</h2>
                        <x-img class="service-block__image" :src="$service->secondary_cover" sizes="(min-width: 992px) 66vw, 100vw" alt="Minh họa {{ $service->title }}" width="960" height="420" loading="lazy" />
                        <ul class="check-list check-list--2col">@foreach ($service->deliverables as $item)<li>{{ $item }}</li>@endforeach</ul>
                    </section>
                @endif

                @if ($service->process)
                    <section class="service-block" id="quy-trinh">
                        <p class="eyebrow">Quy trình thực hiện</p>
                        <h2>Triển khai theo từng bước rõ ràng</h2>
                        <x-service.timeline :items="array_map(fn (array $step): array => [$step['title'], $step['text'] ?? null], $service->process)" />
                    </section>
                @endif
            </div>
        </div>
    </div>

    @if ($service->plans->isNotEmpty())
        <section class="section section--cream" id="bang-gia">
            <div class="container">
                <x-section-head eyebrow="Mức đầu tư tham khảo" title="Chọn theo khối lượng và mức độ hỗ trợ" center />
                <div class="row g-4 row-cols-1 row-cols-md-{{ min(3, $service->plans->count()) }} justify-content-center">
                    @foreach ($service->plans as $plan)
                        <div class="col"><x-card.package :plan="$plan" :number="$loop->iteration" /></div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <x-project-showcase :projects="$showcase['projects']" :linked="$showcase['linked']" />

    @if ($service->faqItems())
        <section class="section section--soft" id="cau-hoi">
            <div class="container">
                <div class="row g-4 g-lg-5">
                    <div class="col-lg-5">
                        <p class="eyebrow">Câu hỏi thường gặp</p>
                        <h2>Làm rõ trước khi triển khai</h2>
                        <button class="btn btn-outline-primary mt-3" type="button" data-bs-toggle="modal" data-bs-target="#consult-modal">Gửi câu hỏi khác</button>
                    </div>
                    <div class="col-lg-7"><x-faq :items="$service->faqItems()" :columns="1" /></div>
                </div>
            </div>
        </section>
    @endif

    <x-lead-section id="lien-he-dich-vu" :title="$service->cta_label" text="Cho biết website hiện tại và phần đang thiếu, chúng tôi sẽ đề xuất phạm vi và chi phí phù hợp." :need="$service->need_label" />
@endsection
