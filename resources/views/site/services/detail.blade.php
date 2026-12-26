@extends('layouts.master')

@php
    $links = array_filter([
        'phu-hop' => $service->audiences ? 'Đối tượng phù hợp' : null,
        'bai-toan' => $service->problems ? 'Vấn đề thường gặp' : null,
        'hang-muc' => $service->scope || $service->pages ? 'Hạng mục dịch vụ' : null,
        'gia-tri' => $service->features || $service->deliverables ? 'Kết quả bàn giao' : null,
        'tu-van-noi-dung' => $service->content ? 'Nội dung nên có' : null,
        'quy-trinh' => 'Quy trình',
        'mau-giao-dien' => $designs->isNotEmpty() ? 'Mẫu giao diện' : null,
        'bang-gia' => $service->plans->isNotEmpty() ? 'Bảng giá' : null,
        'du-an' => $showcase['projects']->isNotEmpty() ? 'Dự án' : null,
        'cau-hoi' => $service->faqItems() ? 'Câu hỏi' : null,
    ]);
    // The admin's [icon, title, text] rows as <x-line-list> takes them.
    $lines = fn (?array $rows, string $icon): array => array_map(fn (array $row): array => [$row['title'], $row['text'] ?? null, ($row['icon'] ?? null) ?: $icon], $rows ?? []);
@endphp

@section('content')
    <x-hero :eyebrow="$service->eyebrow_label" :title="$service->title" :lead="$service->description" :image="$service->image ? $service->cover : null" :image-alt="$service->title" :object="$service->object_name">
        <a class="btn btn-primary" href="#lien-he-dich-vu">{{ $service->cta_label }} <x-icon name="arrow-right" /></a>
        @if ($service->checks_domains)
            <button class="btn btn-outline-light" type="button" data-bs-toggle="modal" data-bs-target="#domain-modal">Kiểm tra tên miền</button>
        @elseif ($designs->isNotEmpty())
            <a class="btn btn-outline-light" href="#mau-giao-dien">Xem mẫu giao diện</a>
        @elseif ($service->group?->shows_themes)
            <a class="btn btn-outline-light" href="{{ route('themes.index') }}">Xem kho giao diện</a>
        @elseif ($service->plans->isNotEmpty())
            <a class="btn btn-outline-light" href="#bang-gia">Xem bảng giá</a>
        @else
            <a class="btn btn-outline-light" href="{{ route('pricing') }}">Xem bảng giá</a>
        @endif
        <x-slot:meta>
            @if ($service->highlight)
                <p class="page-hero__point"><x-icon name="check" />{{ $service->highlight }}</p>
            @endif
        </x-slot:meta>
    </x-hero>

    <div class="section">
        <div class="container service-layout">
            <x-service.aside :price="$service->price_label" fact-label="Thời gian / chu kỳ" :fact="$service->timeline_label" :cta="$service->cta_label" :links="$links" />

            <div class="service-main">
                @if ($service->audiences)
                    <section class="service-block" id="phu-hop">
                        <h2>Dịch vụ này phù hợp với</h2>
                        <ul class="check-list check-list--2col">@foreach ($service->audiences as $audience)<li>{{ $audience }}</li>@endforeach</ul>
                    </section>
                @endif

                @if ($service->problems)
                    <section class="service-block" id="bai-toan">
                        <h2>Vấn đề doanh nghiệp thường gặp</h2>
                        @if ($service->secondary_cover)
                            <x-img class="service-block__image" :src="$service->secondary_cover" sizes="(min-width: 992px) 66vw, 100vw" alt="Minh họa {{ $service->eyebrow_label }}" width="960" height="420" loading="lazy" />
                        @endif
                        <x-line-list :items="$lines($service->problems, 'circle-help')" class="line-list--no" />
                    </section>
                @endif

                @if ($service->scope || $service->pages)
                    <section class="service-block" id="hang-muc">
                        <h2>Hạng mục dịch vụ</h2>
                        <p class="lead-text">Lựa chọn linh hoạt từng hạng mục, không bắt buộc đăng ký trọn gói.</p>
                        @if ($service->scope)
                            <x-line-list :items="$lines($service->scope, 'check')" grid />
                        @endif
                        @if ($service->pages)
                            <ul class="chip-list">@foreach ($service->pages as $page)<li class="chip"><x-icon name="check" />{{ $page }}</li>@endforeach</ul>
                        @endif
                    </section>
                @endif

                @if ($service->features || $service->deliverables)
                    <section class="service-block" id="gia-tri">
                        <h2>Kết quả bàn giao</h2>
                        @if (! $service->problems && $service->secondary_cover)
                            <x-img class="service-block__image" :src="$service->secondary_cover" sizes="(min-width: 992px) 66vw, 100vw" alt="Minh họa {{ $service->eyebrow_label }}" width="960" height="420" loading="lazy" />
                        @endif
                        @if ($service->features)
                            <x-line-list :items="$lines($service->features, 'check')" grid />
                        @endif
                        @if ($service->deliverables)
                            <ul class="check-list check-list--2col">@foreach ($service->deliverables as $item)<li>{{ $item }}</li>@endforeach</ul>
                        @endif
                    </section>
                @endif

                @if ($service->content)
                    <section class="service-block" id="tu-van-noi-dung">
                        <div class="prose">{!! $service->body_html !!}</div>
                    </section>
                @endif

                <section class="service-block" id="quy-trinh">
                    <h2>Quy trình thực hiện</h2>
                    <x-service.timeline :items="$service->process
                        ? array_map(fn (array $step): array => [$step['title'], $step['text'] ?? null], $service->process)
                        : [
                            ['Khảo sát nhu cầu', 'Xác định mục tiêu, khách hàng, dữ liệu hiện có và bài toán cần giải quyết.'],
                            ['Thống nhất cấu trúc', 'Sơ đồ trang, tính năng và bố cục nội dung.'],
                            ['Thiết kế và lập trình', 'Xây dựng giao diện, tính năng và nhập nội dung mẫu để duyệt.'],
                            ['Kiểm thử', 'Kiểm tra hiển thị đa thiết bị, form liên hệ, tốc độ tải và SEO.'],
                            ['Bàn giao', 'Triển khai lên máy chủ, hướng dẫn quản trị và xác nhận phạm vi bảo hành.'],
                        ]" />
                </section>
            </div>
        </div>
    </div>

    @if ($designs->isNotEmpty())
        <section class="section section--dark" id="mau-giao-dien">
            <div class="container">
                <x-section-head :title="'Mẫu giao diện '.mb_strtolower($service->industry->name)" :href="$service->industry->url" link="Xem tất cả mẫu" />
                <div class="row g-4 row-cols-1 row-cols-md-2 row-cols-lg-3">
                    @foreach ($designs as $theme)
                        <div class="col"><x-card.theme :theme="$theme" /></div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    @include('site.services._plans')

    <x-project-showcase :projects="$showcase['projects']" :linked="$showcase['linked']" />

    @if ($service->faqItems())
        <section class="section" id="cau-hoi">
            <div class="container side-by-side">
                <div class="side-by-side__head">
                    <h2>Câu hỏi thường gặp</h2>
                    <p class="lead-text">Gửi câu hỏi để được tư vấn trực tiếp và miễn phí.</p>
                    <button class="btn btn-outline-dark" type="button" data-bs-toggle="modal" data-bs-target="#consult-modal">Gửi câu hỏi khác</button>
                </div>
                <x-faq :items="$service->faqItems()" :columns="1" />
            </div>
        </section>
    @endif

    @include('site.services._related')

    <x-lead-section id="lien-he-dich-vu" :title="$service->cta_label" text="Để lại thông tin về ngành nghề và nhu cầu, chúng tôi liên hệ tư vấn miễn phí, đề xuất giải pháp, tiến độ và chi phí cụ thể." :need="$service->need_label" />
@endsection
