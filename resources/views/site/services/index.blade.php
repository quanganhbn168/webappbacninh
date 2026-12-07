@extends('layouts.master')

@section('content')
    <x-hero
        :image="asset('images/hero-services.webp')" image-alt="Giải pháp website và phần mềm quản trị doanh nghiệp trên máy tính">
        <button class="btn btn-primary" type="button" data-bs-toggle="modal" data-bs-target="#consult-modal">Nhận tư vấn miễn phí <x-icon name="arrow-right" /></button>
        <a class="btn btn-outline-dark" href="#du-an">Xem dự án đã làm</a>
        <x-slot:after>
            <x-trust-row :items="[
                ['icon' => 'rocket', 'title' => 'Triển khai linh hoạt', 'text' => 'Phù hợp nhu cầu doanh nghiệp'],
                ['icon' => 'badge-dollar-sign', 'title' => 'Tối ưu chi phí', 'text' => 'Hiệu quả và bền vững'],
                ['icon' => 'headset', 'title' => 'Hỗ trợ lâu dài', 'text' => 'Đồng hành sau triển khai'],
                ['icon' => 'building-2', 'title' => 'Phù hợp nhiều ngành', 'text' => 'Từ SME đến doanh nghiệp lớn'],
            ]" />
        </x-slot:after>
    </x-hero>
    <x-ad-banners position="after_hero" class="container pt-4" />

    @foreach ([
        ['thiet-ke-website', 'Thiết kế website', 'Chọn theo việc website cần làm: giới thiệu năng lực, bán hàng, thu lead hay làm lại bản cũ.', $websiteServices],
        ['phan-mem-tang-truong', 'Phần mềm & tăng trưởng', 'Phần mềm theo quy trình riêng, quản lý khách hàng và đưa khách về website.', $otherServices],
        ['van-hanh-ha-tang', 'Vận hành & hạ tầng', 'Giữ website chạy ổn định, có nội dung mới và có người chịu trách nhiệm.', $operationServices],
    ] as [$id, $heading, $lead, $services])
        <section @class(['section', 'section--soft' => $loop->even]) id="{{ $id }}">
            <div class="container">
                <x-section-head :title="$heading" :lead="$lead" />
                <div class="row g-4 row-cols-1 row-cols-sm-2 row-cols-lg-4">
                    @foreach ($services as $service)
                        @php($name = $service->card_title ?: $service->need_label)
                        <div class="col">
                            {{-- Under the short name: the full service title, or the description when both are the same. --}}
                            <x-card.service :image="$service->cover" :title="$name" :href="$service->url"
                                :text="$name === $service->title ? \Illuminate\Support\Str::limit((string) ($service->card_text ?: $service->description), 100) : $service->title"
                                :price="$service->plans->first()?->priceText()" />
                        </div>
                    @endforeach
                    @if ($id === 'van-hanh-ha-tang')
                        <div class="col">
                            <x-card.service :image="['src' => asset('images/hero-hosting.webp'), 'srcset' => null]" title="Hosting / Domain / Email" :href="route('hosting')" text="Hạ tầng ổn định, bảo mật cao." />
                        </div>
                    @endif
                </div>
            </div>
        </section>
    @endforeach

    <x-project-showcase :projects="$projects" class="section--soft" />

    @include('site.partials.agency-band', [
        'title' => 'Dành cho Agency / White Label',
        'text' => 'WebApp Bắc Ninh sẵn sàng hợp tác cùng các Agency, Studio, Media… với mô hình White Label, Outsourcing hoặc đối tác kỹ thuật, giúp bạn mở rộng năng lực và nâng cao chất lượng dịch vụ.',
        'benefits' => ['Bàn giao minh bạch, rõ ràng', 'Hỗ trợ backend Laravel, API', 'Mở rộng năng lực kỹ thuật', 'Đảm bảo tiến độ & chất lượng'],
    ])

    <section class="section" id="quy-trinh">
        <div class="container">
            <x-section-head title="Quy trình triển khai dịch vụ" lead="Quy trình làm việc rõ ràng, minh bạch, đảm bảo tiến độ và chất lượng." />
            <x-steps :items="[
                ['clipboard-list', 'Tư vấn & khảo sát', 'Tiếp nhận nhu cầu, phân tích mục tiêu và khảo sát chi tiết.'],
                ['lightbulb', 'Đề xuất giải pháp', 'Tư vấn giải pháp phù hợp và báo giá chi tiết.'],
                ['code', 'Thiết kế & phát triển', 'Triển khai thiết kế, lập trình theo kế hoạch.'],
                ['shield-check', 'Kiểm thử & bàn giao', 'Kiểm tra, nghiệm thu và hướng dẫn sử dụng.'],
                ['headset', 'Hỗ trợ & tối ưu', 'Đồng hành, bảo trì và nâng cấp liên tục.'],
            ]" />
        </div>
    </section>

    @if ($plans->isNotEmpty())
        <section class="section section--soft" id="bang-gia">
            <div class="container">
                <x-section-head title="Chi phí tham khảo" lead="Bảng giá mang tính tham khảo, có thể điều chỉnh theo yêu cầu cụ thể của từng dự án." :href="route('pricing')" link="Xem bảng giá chi tiết" />
                <div class="row g-4 row-cols-1 row-cols-sm-2 row-cols-xl-4">
                    @foreach ($plans as $plan)
                        <div class="col"><x-card.price :plan="$plan" /></div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <section class="section" id="cau-hoi">
        <div class="container">
            <x-section-head title="Câu hỏi thường gặp" lead="Một số câu hỏi phổ biến về dịch vụ của WebApp Bắc Ninh." />
            <x-faq :items="[
                ['Thời gian triển khai bao lâu?', 'Thời gian cụ thể phụ thuộc vào phạm vi, số lượng giao diện và tính năng. Sau khi thống nhất yêu cầu, hai bên sẽ chốt tiến độ theo từng hạng mục trong báo giá và hợp đồng.'],
                ['Bàn giao source code như thế nào?', 'Phạm vi bàn giao source code, cơ sở dữ liệu, tài liệu và thông tin triển khai được thống nhất theo hợp đồng.'],
                ['Có hỗ trợ nội dung không?', 'Có thể hỗ trợ biên tập và nhập nội dung theo phạm vi đã thống nhất. Các hạng mục nội dung bổ sung sẽ được báo giá riêng trước khi triển khai.'],
                ['Có hỗ trợ vận hành sau bàn giao không?', 'Gói hỗ trợ, thời hạn và mức độ hỗ trợ phụ thuộc vào dịch vụ đã lựa chọn. Các nhu cầu bảo trì, cập nhật và vận hành định kỳ có thể được thống nhất riêng.'],
                ['Có thể nâng cấp thêm module không?', 'Có thể khảo sát và bổ sung các module như booking, CRM, bán hàng hoặc tích hợp API theo kiến trúc hệ thống và yêu cầu thực tế.'],
            ]" />
        </div>
    </section>

    <x-cta-banner title="Sẵn sàng bắt đầu dự án của bạn?" text="Hãy để WebApp Bắc Ninh đồng hành cùng bạn trên hành trình chuyển đổi số." />
@endsection
