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
                <h2>Để lại số, chúng tôi gọi lại</h2>
                <p class="lead-text mt-3 mb-4">Ghi được càng rõ việc cần làm thì càng nhanh có báo giá. Chưa rõ cũng không sao, chúng tôi hỏi thêm khi gọi.</p>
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
            <x-section-head title="Hay được hỏi trước khi làm" />
            <x-faq :items="[
                ['Làm một website hoặc phần mềm mất bao lâu?', 'Tùy phần việc, nội dung và những gì cần kết nối. Ngày xong được ghi trong báo giá sau khi hai bên chốt yêu cầu.'],
                ['Giá tính thế nào?', 'Theo số trang, thiết kế, chức năng và dịch vụ đi kèm. Anh chị xem trước ở trang bảng giá, hoặc gửi yêu cầu để nhận báo giá chi tiết.'],
                ['Xong rồi có được hỗ trợ không?', 'Có. Thời gian và phần việc hỗ trợ được ghi trong hợp đồng.'],
                ['Thanh toán thế nào?', 'Chia theo từng đợt, ghi rõ trong hợp đồng trước khi làm.'],
            ]" />
        </div>
    </section>

    @include('site.partials.agency-band')
@endsection
