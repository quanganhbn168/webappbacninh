@extends('layouts.master')

@php
    $links = array_filter([
        'phu-hop' => $service->audiences ? 'Phù hợp với ai' : null,
        'bai-toan' => $service->problems ? 'Bài toán thường gặp' : null,
        'hang-muc' => $service->scope || $service->pages ? 'Hạng mục triển khai' : null,
        'gia-tri' => $service->features || $service->deliverables ? 'Giá trị bàn giao' : null,
        'quy-trinh' => 'Quy trình',
        'bang-gia' => $service->plans->isNotEmpty() ? 'Bảng giá' : null,
        'du-an' => $showcase['projects']->isNotEmpty() ? 'Dự án' : null,
        'cau-hoi' => $service->faqItems() ? 'Câu hỏi' : null,
    ]);
@endphp

@section('content')
    <x-hero :eyebrow="$service->eyebrow_label" :title="$service->title" :lead="$service->description" :image="$service->cover" :image-alt="$service->title">
        <a class="btn btn-primary" href="#lien-he-dich-vu">{{ $service->cta_label }} <x-icon name="arrow-right" /></a>
        @if ($service->group?->shows_themes)
            <a class="btn btn-outline-dark" href="{{ route('themes.index') }}">Xem kho giao diện</a>
        @else
            <a class="btn btn-outline-dark" href="{{ route('pricing') }}">Xem bảng giá</a>
        @endif
        <x-slot:meta>
            @if ($service->highlight)
                <p class="fw-semibold text-primary-emphasis mt-3 mb-0">{{ $service->highlight }}</p>
            @endif
        </x-slot:meta>
    </x-hero>

    <div class="section">
        <div class="container service-layout">
            <x-service.aside :price="$service->price_label" fact-label="Thời gian / chu kỳ" :fact="$service->timeline_label" :cta="$service->cta_label" :links="$links" />

            <div class="service-main">
                @if ($service->audiences)
                    <section class="service-block service-block--box" id="phu-hop">
                        <h2>Dịch vụ này phù hợp với</h2>
                        <ul class="check-list check-list--gold check-list--2col">@foreach ($service->audiences as $audience)<li>{{ $audience }}</li>@endforeach</ul>
                    </section>
                @endif

                @if ($service->problems)
                    <section class="service-block" id="bai-toan">
                        <p class="eyebrow">Bài toán thường gặp</p>
                        <h2>Cần xử lý đúng vấn đề trước khi bắt tay vào làm</h2>
                        <x-img class="service-block__image" :src="$service->secondary_cover" sizes="(min-width: 992px) 66vw, 100vw" alt="Minh họa {{ $service->eyebrow_label }}" width="960" height="420" loading="lazy" />
                        <ul class="info-list info-list--grid">
                            @foreach ($service->problems as $problem)
                                <li><span class="icon-tile"><x-icon :name="$problem['icon'] ?? 'circle-help'" /></span><div><h3>{{ $problem['title'] }}</h3><p>{{ $problem['text'] ?? '' }}</p></div></li>
                            @endforeach
                        </ul>
                    </section>
                @endif

                @if ($service->scope || $service->pages)
                    <section class="service-block" id="hang-muc">
                        <p class="eyebrow">Phạm vi triển khai</p>
                        <h2>Hạng mục triển khai cốt lõi</h2>
                        <p class="lead-text">Danh sách được điều chỉnh theo dữ liệu thực tế. Không bắt doanh nghiệp mua những hạng mục không dùng đến.</p>
                        @if ($service->scope)
                            <ul class="info-list info-list--grid">
                                @foreach ($service->scope as $item)
                                    <li><span class="icon-tile"><x-icon :name="$item['icon'] ?? 'check'" /></span><div><h3>{{ $item['title'] }}</h3><p>{{ $item['text'] ?? '' }}</p></div></li>
                                @endforeach
                            </ul>
                        @endif
                        @if ($service->pages)
                            <ul class="chip-list">@foreach ($service->pages as $page)<li><x-icon name="check" />{{ $page }}</li>@endforeach</ul>
                        @endif
                    </section>
                @endif

                @if ($service->features || $service->deliverables)
                    <section class="service-block" id="gia-tri">
                        <p class="eyebrow">Giá trị bàn giao</p>
                        <h2>Kết quả bạn nhận được và dùng được hằng ngày</h2>
                        @if (! $service->problems && $service->secondaryImage)
                            <x-img class="service-block__image" :src="$service->secondary_cover" sizes="(min-width: 992px) 66vw, 100vw" alt="Minh họa {{ $service->eyebrow_label }}" width="960" height="420" loading="lazy" />
                        @endif
                        @if ($service->features)
                            <ul class="info-list info-list--grid">
                                @foreach ($service->features as $feature)
                                    <li><span class="icon-tile"><x-icon :name="$feature['icon'] ?? 'check'" /></span><div><h3>{{ $feature['title'] }}</h3><p>{{ $feature['text'] ?? '' }}</p></div></li>
                                @endforeach
                            </ul>
                        @endif
                        @if ($service->deliverables)
                            <ul class="check-list check-list--2col">@foreach ($service->deliverables as $item)<li>{{ $item }}</li>@endforeach</ul>
                        @endif
                    </section>
                @endif

                <section class="service-block" id="quy-trinh">
                    <p class="eyebrow">Quy trình</p>
                    <h2>Từng bước rõ ràng trước khi bàn giao</h2>
                    <x-service.timeline :items="$service->process
                        ? array_map(fn (array $step): array => [$step['title'], $step['text'] ?? null], $service->process)
                        : [
                            ['Khảo sát nhu cầu', 'Mục tiêu, khách hàng, dữ liệu hiện có và vấn đề cần xử lý.'],
                            ['Chốt cấu trúc', 'Sơ đồ trang, chức năng, nội dung và hướng thiết kế.'],
                            ['Thiết kế & phát triển', 'Triển khai giao diện, chức năng và dữ liệu mẫu.'],
                            ['Kiểm thử', 'Responsive, form, tốc độ, SEO và các tình huống sử dụng.'],
                            ['Bàn giao', 'Đưa lên hosting, hướng dẫn quản trị và thống nhất bảo hành.'],
                        ]" />
                </section>
            </div>
        </div>
    </div>

    @if ($service->plans->isNotEmpty())
        <section class="section section--cream" id="bang-gia">
            <div class="container">
                <x-section-head eyebrow="Mức đầu tư tham khảo" title="Chọn theo phạm vi thực tế" lead="Chi phí cuối cùng được xác định sau khi chốt dữ liệu, chức năng và tiến độ." center />
                <div class="row g-4 row-cols-1 {{ $service->plans->count() === 4 ? 'row-cols-md-2 row-cols-xl-4' : 'row-cols-md-'.min(3, $service->plans->count()) }} justify-content-center">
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
                        <h2>Làm rõ trước khi bắt đầu</h2>
                        <p class="lead-text my-3">Phần còn phụ thuộc dữ liệu hoặc hệ thống hiện tại sẽ được khảo sát trước khi báo giá chính thức.</p>
                        <button class="btn btn-outline-primary" type="button" data-bs-toggle="modal" data-bs-target="#consult-modal">Gửi câu hỏi khác</button>
                    </div>
                    <div class="col-lg-7"><x-faq :items="$service->faqItems()" :columns="1" /></div>
                </div>
            </div>
        </section>
    @endif

    <x-lead-section id="lien-he-dich-vu" :title="$service->cta_label" text="Gửi ngành nghề, mục tiêu và dữ liệu đang có. WebApp Bắc Ninh sẽ đề xuất cấu trúc, tiến độ và mức đầu tư phù hợp." :need="$service->need_label" />
@endsection
