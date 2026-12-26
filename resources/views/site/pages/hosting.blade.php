@extends('layouts.master')

@section('content')
    <x-hero object="may-chu"
        :breadcrumbs="[['name' => 'Trang chủ', 'url' => route('home')], ['name' => 'Dịch vụ', 'url' => route('services.overview')], ['name' => 'Hosting - Domain - Email', 'url' => route('hosting')]]">
        <button class="btn btn-primary" type="button" data-bs-toggle="modal" data-bs-target="#domain-modal">Kiểm tra tên miền <x-icon name="arrow-right" /></button>
        <a class="btn btn-outline-light" href="#bang-gia-hosting">Xem giá hosting</a>
        <x-slot:after>
            <x-trust-row :items="[
                ['icon' => 'server', 'title' => 'Máy chủ tự quản lý', 'text' => 'Không phải chờ bên thứ ba khi có lỗi'],
                ['icon' => 'shield-check', 'title' => 'Có SSL', 'text' => 'Khách vào thấy ổ khóa an toàn'],
                ['icon' => 'hard-drive', 'title' => 'Sao lưu định kỳ', 'text' => 'Hỏng thì lấy lại được'],
                ['icon' => 'headset', 'title' => 'Một số để gọi', 'text' => 'Web, tên miền, email đều hỏi một nơi'],
            ]" />
        </x-slot:after>
    </x-hero>

    <section class="section">
        <div class="container side-by-side">
            <div class="side-by-side__head">
                <h2>Web chạy hay không, nằm ở phần khách không nhìn thấy.</h2>
                <p class="lead-text">Máy chủ, tên miền và email mỗi thứ một nơi thì lúc hỏng không biết hỏi ai.</p>
                <button class="btn btn-dark" type="button" data-bs-toggle="modal" data-bs-target="#consult-modal">Hỏi về web của tôi</button>
            </div>
            <x-line-list class="line-list--no" :items="[
                ['Web chậm, hay lỗi', 'Khách chờ không được là đi chỗ khác.', 'gauge'],
                ['Không ai lo bảo mật', 'Bị chèn mã lạ, mất dữ liệu mà không biết từ bao giờ.', 'shield'],
                ['Email lúc được lúc không', 'Báo giá gửi đi rơi vào thư rác, khách bảo không nhận được.', 'mail'],
                ['Tên miền sắp hết hạn', 'Quên gia hạn là người khác mua mất.', 'globe'],
            ]" />
        </div>
    </section>

    <section class="section section--soft" id="ha-tang">
        <div class="container">
            <x-section-head title="Chúng tôi lo những phần này" lead="Lấy trọn hoặc chỉ lấy phần đang thiếu." />
            <x-line-list grid :items="[
                ['Tên miền', 'Đăng ký, gia hạn, trỏ về web và email.', 'globe'],
                ['Hosting', 'Chỗ đặt web, chọn theo lượng khách vào web.', 'server'],
                ['Máy chủ riêng', 'Cho phần mềm quản lý, web nhiều người dùng cùng lúc.', 'cloud'],
                ['SSL và bảo mật', 'Chứng chỉ SSL, tường lửa, sao lưu và theo dõi.', 'lock'],
                ['Email theo tên công ty', 'ten@congty.vn, dùng Google Workspace hoặc Microsoft 365.', 'mail'],
                ['Trông máy chủ', 'Cài đặt, theo dõi, sao lưu và xử lý khi có sự cố.', 'settings-2'],
            ]" />
        </div>
    </section>

    @if ($plans->isNotEmpty())
        <section class="section" id="bang-gia-hosting">
            <div class="container">
                <x-section-head title="Giá hosting" lead="Trả theo năm. Chưa biết web mình cần gói nào thì hỏi, chúng tôi xem giúp." />
                <x-plans :plans="$plans" />
            </div>
        </section>
    @endif

    @if ($addons->isNotEmpty())
        <section class="section section--soft">
            <div class="container side-by-side">
                <div class="side-by-side__head">
                    <h2>Mua thêm khi cần</h2>
                    <p class="lead-text">Bấm vào phần cần thêm, để lại số là có người gọi lại.</p>
                </div>
                <ul class="price-lines">
                    @foreach ($addons as $addon)
                        <li><x-price-line :icon="$addon->icon ?: 'layers'" :title="$addon->name" :text="$addon->summary" :price="$addon->priceText()" /></li>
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

    <x-cta-banner title="Web đang để ở nơi khác? Chúng tôi chuyển giúp." text="Sao lưu, chuyển sang, chạy thử rồi mới đổi địa chỉ." button="Hỏi về chuyển web" :secondary-href="route('services.overview')" secondary-label="Xem các dịch vụ khác" />
@endsection
