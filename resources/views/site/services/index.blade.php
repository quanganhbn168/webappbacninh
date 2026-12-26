@extends('layouts.master')

@section('content')
    <x-hero object="cua-so">
        <button class="btn btn-primary" type="button" data-bs-toggle="modal" data-bs-target="#consult-modal">Nhận tư vấn miễn phí <x-icon name="arrow-right" /></button>
        <a class="btn btn-outline-light" href="#du-an">Xem dự án đã làm</a>
    </x-hero>
    <x-ad-banners position="after_hero" class="container pt-4" />

    {{-- One block per group: its name stays on the left while its services scroll by. --}}
    @foreach ($groups as $group)
        <section @class(['section', 'section--soft' => $loop->even]) id="{{ $group->slug }}">
            <div class="container side-by-side">
                <div class="side-by-side__head">
                    <h2>{{ $group->name }}</h2>
                    @if ($group->description)
                        <p class="lead-text">{{ $group->description }}</p>
                    @endif
                    @if ($group->services->count() > 1)
                        <a class="link-arrow" href="{{ $group->url }}">Xem danh mục <span class="visually-hidden">{{ $group->name }}</span><x-icon name="arrow-right" /></a>
                    @endif
                </div>
                <ul class="price-lines">
                    @foreach ($group->services as $service)
                        <li><x-price-line :href="$service->url" :icon="$service->icon_class" :title="$service->name" :price="$service->starting_price" :text="$service->card_line" /></li>
                    @endforeach
                </ul>
            </div>
        </section>
    @endforeach

    <x-project-showcase :projects="$projects" />

    <section class="section" id="quy-trinh">
        <div class="container">
            <x-section-head title="Quy trình triển khai" lead="Năm bước, mỗi bước đều có hạng mục và thời hạn cụ thể." />
            <x-steps />
        </div>
    </section>

    @if ($plans->isNotEmpty())
        <section class="section section--soft" id="bang-gia">
            <div class="container">
                <x-section-head title="Bảng giá tham khảo" lead="Chi phí chính thức được ghi trong báo giá sau khi thống nhất phạm vi công việc." :href="route('pricing')" link="Xem bảng giá đầy đủ" />
                <x-plans :plans="$plans" details />
            </div>
        </section>
    @endif

    @include('site.partials.agency-band')

    <section class="section" id="cau-hoi">
        <div class="container">
            <x-section-head title="Câu hỏi thường gặp" />
            <x-faq :items="[
                ['Thời gian thiết kế một website là bao lâu?', 'Tùy số trang và tính năng. Sau khi thống nhất yêu cầu, tiến độ từng giai đoạn được ghi rõ trong báo giá và hợp đồng.'],
                ['Mã nguồn có được bàn giao không?', 'Có. Phạm vi bàn giao (mã nguồn, cơ sở dữ liệu, tài khoản) được ghi rõ trong hợp đồng.'],
                ['Doanh nghiệp chưa có nội dung thì sao?', 'Chúng tôi hỗ trợ biên tập và nhập nội dung theo phạm vi đã thống nhất. Phần phát sinh được báo giá riêng trước khi thực hiện.'],
                ['Sau khi bàn giao có được hỗ trợ không?', 'Có. Thời gian và phạm vi hỗ trợ tùy theo dịch vụ. Nếu cần quản trị website hằng tháng, anh chị có thể chọn gói bảo trì.'],
                ['Có thể nâng cấp thêm tính năng sau này không?', 'Có. Website có thể bổ sung đặt lịch, quản lý khách hàng, bán hàng hoặc tích hợp phần mềm đang dùng. Chúng tôi khảo sát hệ thống hiện tại rồi gửi báo giá.'],
            ]" />
        </div>
    </section>

    <x-cta-banner title="Tư vấn giải pháp phù hợp cho doanh nghiệp" text="Tư vấn miễn phí, đề xuất đúng nhu cầu và báo giá trước khi triển khai." />
@endsection
