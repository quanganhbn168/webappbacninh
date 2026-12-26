@extends('layouts.master')

@php($map = 'https://www.google.com/maps/search/?api=1&query='.rawurlencode((string) site_config('address')))

@section('content')
    <x-hero object="hop-thu" class="page-hero--compact">
        <x-slot:meta>
            <x-contacts class="page-hero__contacts" />
        </x-slot:meta>
    </x-hero>

    <section class="section section--soft" id="gui-yeu-cau">
        <div class="container closing align-items-start">
            <div>
                <h2>Đăng ký tư vấn miễn phí</h2>
                <p class="lead-text mt-3 mb-4">Để lại thông tin, chúng tôi sẽ liên hệ lại. Yêu cầu càng cụ thể, báo giá càng nhanh và chính xác.</p>
                <h3 class="visually-hidden">Thông tin liên hệ</h3>
                <ul class="price-lines contact-lines">
                    <li><x-icon name="phone" /><div><small>Hotline</small><strong>{{ site_config('phone') }}</strong>@if (site_config('phone_secondary'))<span>{{ site_config('phone_secondary') }}</span>@endif</div></li>
                    <li><x-icon name="mail" /><div><small>Email</small><strong class="text-break">{{ site_config('email') }}</strong></div></li>
                    <li><x-icon name="map-pin" /><div><small>Địa chỉ</small><strong>{{ site_config('address') }}</strong><a class="link-arrow" href="{{ $map }}" target="_blank" rel="noopener">Xem trên bản đồ <x-icon name="arrow-right" /></a></div></li>
                    <li><x-icon name="clock" /><div><small>Giờ làm việc</small><strong>{{ site_config('working_time') ?: 'Thứ 2 – Thứ 7' }}</strong></div></li>
                </ul>
            </div>
            <div class="closing__form shadow">
                <x-lead-form id="contact" :need-options="['Thiết kế Website', 'Landing Page', 'CRM & Phần mềm', 'Booking System', 'Hosting / Domain / Email', 'SEO & Marketing', 'Chăm sóc & Vận hành', 'Hợp tác Agency / White Label', 'Tư vấn giải pháp']" />
            </div>
        </div>
    </section>

    <section class="section">
        <div class="container">
            <x-section-head title="Câu hỏi thường gặp" />
            <x-faq :items="[
                ['Thời gian triển khai website hoặc phần mềm là bao lâu?', 'Tùy phạm vi công việc, nội dung và mức độ tích hợp. Tiến độ được ghi trong báo giá sau khi hai bên thống nhất yêu cầu.'],
                ['Chi phí được tính như thế nào?', 'Theo số trang, thiết kế, tính năng và dịch vụ đi kèm. Anh chị tham khảo trang bảng giá hoặc gửi yêu cầu để nhận báo giá chi tiết.'],
                ['Sau khi bàn giao có được hỗ trợ không?', 'Có. Thời gian và phạm vi hỗ trợ được ghi trong hợp đồng.'],
                ['Hình thức thanh toán như thế nào?', 'Thanh toán theo từng giai đoạn, quy định rõ trong hợp đồng trước khi triển khai.'],
            ]" />
        </div>
    </section>

    @include('site.partials.agency-band')
@endsection
