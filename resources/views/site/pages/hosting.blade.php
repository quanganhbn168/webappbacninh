@extends('layouts.master')

@section('content')
    <x-hero object="may-chu"
        :breadcrumbs="[['name' => 'Trang chủ', 'url' => route('home')], ['name' => 'Dịch vụ', 'url' => route('services.overview')], ['name' => 'Hosting - Domain - Email', 'url' => route('hosting')]]">
        <button class="btn btn-primary" type="button" data-bs-toggle="modal" data-bs-target="#domain-modal">Kiểm tra tên miền <x-icon name="arrow-right" /></button>
        <a class="btn btn-outline-light" href="#bang-gia-hosting">Xem giá hosting</a>
        <x-slot:after>
            <x-trust-row :items="[
                ['icon' => 'server', 'title' => 'Trực tiếp quản trị máy chủ', 'text' => 'Xử lý sự cố không qua trung gian'],
                ['icon' => 'shield-check', 'title' => 'Chứng chỉ SSL', 'text' => 'Kết nối bảo mật HTTPS'],
                ['icon' => 'hard-drive', 'title' => 'Sao lưu định kỳ', 'text' => 'Khôi phục dữ liệu khi có sự cố'],
                ['icon' => 'headset', 'title' => 'Một đầu mối hỗ trợ', 'text' => 'Website, tên miền và email'],
            ]" />
        </x-slot:after>
    </x-hero>

    <section class="section">
        <div class="container side-by-side">
            <div class="side-by-side__head">
                <h2>Hạ tầng quyết định độ ổn định của website</h2>
                <p class="lead-text">Hosting, tên miền và email phân tán ở nhiều nhà cung cấp khiến việc xử lý sự cố chậm trễ, thiếu đầu mối chịu trách nhiệm.</p>
                <button class="btn btn-dark" type="button" data-bs-toggle="modal" data-bs-target="#consult-modal">Nhận tư vấn hạ tầng</button>
            </div>
            <x-line-list class="line-list--no" :items="[
                ['Website chậm, thường xuyên gián đoạn', 'Khách hàng rời trang và chọn đối thủ.', 'gauge'],
                ['Lỗ hổng bảo mật', 'Website bị chèn mã độc, mất dữ liệu mà không được phát hiện kịp thời.', 'shield'],
                ['Email không ổn định', 'Báo giá, hợp đồng gửi đi rơi vào hộp thư rác.', 'mail'],
                ['Tên miền hết hạn', 'Không gia hạn đúng thời điểm, nguy cơ mất tên miền thương hiệu.', 'globe'],
            ]" />
        </div>
    </section>

    <section class="section section--soft" id="ha-tang">
        <div class="container">
            <x-section-head title="Dịch vụ hạ tầng" lead="Đăng ký trọn gói hoặc từng dịch vụ theo nhu cầu." />
            <x-line-list grid :items="[
                ['Tên miền', 'Đăng ký, gia hạn, cấu hình DNS cho website và email.', 'globe'],
                ['Hosting', 'Lưu trữ website, cấu hình theo lượng truy cập.', 'server'],
                ['Máy chủ riêng (VPS)', 'Dành cho phần mềm quản lý và website có lượng truy cập lớn.', 'cloud'],
                ['SSL và bảo mật', 'Chứng chỉ SSL, tường lửa, sao lưu và giám sát.', 'lock'],
                ['Email doanh nghiệp', 'ten@congty.vn, sử dụng Google Workspace hoặc Microsoft 365.', 'mail'],
                ['Quản trị máy chủ', 'Cài đặt, giám sát, sao lưu và xử lý sự cố.', 'settings-2'],
            ]" />
        </div>
    </section>

    @if ($plans->isNotEmpty())
        <section class="section" id="bang-gia-hosting">
            <div class="container">
                <x-section-head title="Bảng giá hosting" lead="Thanh toán theo năm. Liên hệ để được tư vấn gói phù hợp với website." />
                <x-plans :plans="$plans" />
            </div>
        </section>
    @endif

    @if ($addons->isNotEmpty())
        <section class="section section--soft" id="mua-them">
            <div class="container side-by-side">
                <div class="side-by-side__head">
                    <h2>Dịch vụ bổ sung</h2>
                    <p class="lead-text">Đăng ký thêm theo nhu cầu, không bắt buộc.</p>
                </div>
                <ul class="price-lines">
                    @foreach ($addons as $addon)
                        <li><x-price-line :href="$addon->rowUrl()" :icon="$addon->icon ?: 'layers'" :title="$addon->name" :text="$addon->summary" :price="$addon->rowPrice()" /></li>
                    @endforeach
                </ul>
            </div>
        </section>
    @endif

    <section class="section">
        <div class="container">
            <x-section-head title="Câu hỏi thường gặp" />
            <x-faq :items="[
                ['Tôi đã có tên miền ở nơi khác, có dùng được không?', 'Được. Chúng tôi hướng dẫn trỏ DNS hoặc chuyển tên miền về quản lý tập trung, không làm gián đoạn website và email đang chạy.'],
                ['Email doanh nghiệp khác gì email miễn phí?', 'Email theo tên miền (ten@congty.vn) nhìn tin hơn, quản lý được tài khoản nhân viên và ít bị vào thư rác hơn khi cấu hình đầy đủ SPF, DKIM, DMARC.'],
                ['Website có được sao lưu không?', 'Các gói hosting đều có sao lưu định kỳ. Gói Business và Pro sao lưu hằng ngày hoặc nhiều phiên bản để khôi phục nhanh khi có sự cố.'],
                ['Chuyển website từ hosting cũ có mất dữ liệu không?', 'Chúng tôi sao lưu và chuyển toàn bộ mã nguồn, cơ sở dữ liệu, email trước khi đổi DNS để website hoạt động liên tục.'],
            ]" />
        </div>
    </section>

    <x-cta-banner title="Chuyển website từ nhà cung cấp khác" text="Sao lưu, chuyển dữ liệu và kiểm thử đầy đủ trước khi đổi DNS." button="Tư vấn chuyển hosting" :secondary-href="route('services.overview')" secondary-label="Xem các dịch vụ khác" />
@endsection
