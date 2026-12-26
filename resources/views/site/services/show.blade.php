@extends('layouts.master')

@php
    $links = array_filter([
        'phu-hop' => $service->audiences ? 'Phù hợp với ai' : null,
        'bai-toan' => $service->problems ? 'Khi nào nên làm' : null,
        'hang-muc' => $service->scope || $service->pages ? 'Chúng tôi làm gì' : null,
        'gia-tri' => $service->features || $service->deliverables ? 'Anh chị nhận được' : null,
        'quy-trinh' => 'Các bước',
        'bang-gia' => $service->plans->isNotEmpty() ? 'Giá' : null,
        'du-an' => $showcase['projects']->isNotEmpty() ? 'Dự án' : null,
        'cau-hoi' => $service->faqItems() ? 'Câu hỏi' : null,
    ]);
    // The admin's [icon, title, text] rows as <x-line-list> takes them.
    $lines = fn (?array $rows, string $icon): array => array_map(fn (array $row): array => [$row['title'], $row['text'] ?? null, ($row['icon'] ?? null) ?: $icon], $rows ?? []);
@endphp

@section('content')
    <x-hero :eyebrow="$service->eyebrow_label" :title="$service->title" :lead="$service->description" :image="$service->image ? $service->cover : null" :image-alt="$service->title" :object="$service->object_name">
        <a class="btn btn-primary" href="#lien-he-dich-vu">{{ $service->cta_label }} <x-icon name="arrow-right" /></a>
        @if ($service->group?->shows_themes)
            <a class="btn btn-outline-light" href="{{ route('themes.index') }}">Xem kho giao diện</a>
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
                        <h2>Anh chị nên làm khi gặp những việc này</h2>
                        @if ($service->secondary_cover)
                            <x-img class="service-block__image" :src="$service->secondary_cover" sizes="(min-width: 992px) 66vw, 100vw" alt="Minh họa {{ $service->eyebrow_label }}" width="960" height="420" loading="lazy" />
                        @endif
                        <x-line-list :items="$lines($service->problems, 'circle-help')" class="line-list--no" />
                    </section>
                @endif

                @if ($service->scope || $service->pages)
                    <section class="service-block" id="hang-muc">
                        <h2>Chúng tôi làm những gì?</h2>
                        <p class="lead-text">Phần nào anh chị không dùng tới thì bỏ ra, không phải mua cả gói.</p>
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
                        <h2>Xong việc, anh chị nhận được</h2>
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

                <section class="service-block" id="quy-trinh">
                    <h2>Các bước làm</h2>
                    <x-service.timeline :items="$service->process
                        ? array_map(fn (array $step): array => [$step['title'], $step['text'] ?? null], $service->process)
                        : [
                            ['Khảo sát nhu cầu', 'Mục tiêu, khách hàng, dữ liệu đang có và việc cần xử lý.'],
                            ['Chốt cấu trúc', 'Gồm những trang nào, chức năng gì, trình bày ra sao.'],
                            ['Thiết kế và làm web', 'Dựng giao diện, chức năng, đưa nội dung mẫu vào cho anh chị xem.'],
                            ['Kiểm tra', 'Xem trên điện thoại và máy tính, thử form, tốc độ, cách hiện trên Google.'],
                            ['Bàn giao', 'Đưa web lên máy chủ, chỉ cách tự sửa bài và chốt phần bảo hành.'],
                        ]" />
                </section>
            </div>
        </div>
    </div>

    @if ($service->plans->isNotEmpty())
        <section class="section section--soft" id="bang-gia">
            <div class="container">
                <x-section-head title="Giá để anh chị tính trước" lead="Giá cuối cùng ghi trong báo giá, sau khi chốt nội dung, chức năng và ngày xong." />
                <x-plans :plans="$service->plans" anchor="#lien-he-dich-vu" />
            </div>
        </section>
    @endif

    <x-project-showcase :projects="$showcase['projects']" :linked="$showcase['linked']" />

    @if ($service->faqItems())
        <section class="section" id="cau-hoi">
            <div class="container side-by-side">
                <div class="side-by-side__head">
                    <h2>Câu hỏi thường gặp</h2>
                    <p class="lead-text">Chưa thấy câu của mình ở đây thì anh chị cứ hỏi thẳng.</p>
                    <button class="btn btn-outline-dark" type="button" data-bs-toggle="modal" data-bs-target="#consult-modal">Gửi câu hỏi khác</button>
                </div>
                <x-faq :items="$service->faqItems()" :columns="1" />
            </div>
        </section>
    @endif

    <x-lead-section id="lien-he-dich-vu" :title="$service->cta_label" text="Cho chúng tôi biết anh chị làm ngành gì, cần gì và đang có gì. Chúng tôi gọi lại, nói rõ nên làm phần nào, bao lâu xong và hết bao nhiêu." :need="$service->need_label" />
@endsection
