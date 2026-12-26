@extends('layouts.master')

@section('content')
    <x-hero object="manh-ghep">
        <a class="btn btn-primary" href="#mo-hinh">Xem các cách hợp tác <x-icon name="arrow-right" /></a>
        <a class="btn btn-outline-light" href="#agency-contact">Trao đổi dự án</a>
        <x-slot:after>
            <x-trust-row :items="[
                ['icon' => 'handshake', 'title' => 'Không giành khách', 'text' => 'Khách của anh chị vẫn là của anh chị'],
                ['icon' => 'eye-off', 'title' => 'Làm dưới tên anh chị', 'text' => 'Không cần nhắc tới chúng tôi'],
                ['icon' => 'list-checks', 'title' => 'Rõ đầu việc', 'text' => 'Thế nào là xong đều ghi trước'],
                ['icon' => 'messages-square', 'title' => 'Báo tiến độ đều', 'text' => 'Nói chuyện thẳng với người làm'],
            ]" />
        </x-slot:after>
    </x-hero>

    <section class="section" id="mo-hinh">
        <div class="container side-by-side">
            <div class="side-by-side__head">
                <h2>Bốn cách làm cùng nhau</h2>
                <p class="lead-text">Chọn cách hợp với việc của anh chị, đổi cách theo từng dự án cũng được.</p>
            </div>
            <x-line-list :items="[
                ['Giới thiệu khách', 'Anh chị kết nối. Chúng tôi tư vấn, làm và báo tiến độ theo cách đã thống nhất.', 'users-round'],
                ['Làm dưới tên anh chị', 'Anh chị đứng tên và nói chuyện với khách, chúng tôi làm phần kỹ thuật phía sau.', 'eye-off'],
                ['Chia việc cùng làm', 'Anh chị lo chiến lược, nội dung hoặc thiết kế. Chúng tôi lo lập trình.', 'handshake'],
                ['Nhận riêng từng phần', 'Giao diện, phần quản trị, landing page, kết nối phần mềm, sửa lỗi hoặc trông web đang chạy.', 'puzzle'],
            ]" />
        </div>
    </section>

    <section class="section section--soft">
        <div class="container">
            <x-section-head title="Những phần chúng tôi nhận làm" lead="Trọn dự án hoặc tách ra từng phần, từng giai đoạn." />
            <x-line-list grid :items="[
                ['Website doanh nghiệp', 'Giao diện, trang quản trị, dịch vụ, dự án, bài viết, nhiều thứ tiếng.', 'building-2'],
                ['Website bán hàng', 'Sản phẩm, giỏ hàng, đặt hàng, thanh toán và vận chuyển.', 'shopping-cart'],
                ['Landing page', 'Trang chạy quảng cáo, form nhận khách, đo chuyển đổi.', 'app-window'],
                ['Kết nối phần mềm', 'Zalo OA, CRM, thanh toán, dữ liệu hoặc dịch vụ của bên khác.', 'plug'],
                ['Sửa lỗi và bảo trì', 'Nhận hệ thống đang chạy, sửa lỗi và trông về sau.', 'wrench'],
                ['Chức năng riêng', 'Quản trị, form, bảng số liệu, quy trình theo yêu cầu.', 'puzzle'],
            ]" />
        </div>
    </section>

    <section class="section section--dark">
        <div class="container side-by-side">
            <div class="side-by-side__head">
                <h2>Không nhận dự án bằng một câu “cứ làm đi”</h2>
                <p class="lead-text">Trước khi bắt đầu phải có: việc cần làm, một người đầu mối và cách nghiệm thu.</p>
            </div>
            <x-service.timeline :items="[
                ['Anh chị gửi yêu cầu', 'Mục tiêu, các trang cần có, bản thiết kế, chức năng và hạn xong.'],
                ['Chúng tôi xem và trả lời', 'Phần nào làm được, phần nào rủi ro, còn thiếu dữ liệu gì.'],
                ['Báo giá và ngày xong', 'Tách từng giai đoạn, từng đầu việc và điều kiện nghiệm thu.'],
                ['Làm và bàn giao', 'Báo tiến độ đều, chạy thử và hỗ trợ sau khi bàn giao.'],
            ]" />
        </div>
    </section>

    <section class="section">
        <div class="container">
            <div class="row gy-5 gx-lg-5">
                <div class="col-lg-6">
                    <h2 class="mb-4">Hợp với anh chị nếu</h2>
                    <x-line-list icon="circle-check" :items="[
                        ['Là agency marketing, truyền thông', 'Có khách cần web nhưng không nuôi đội lập trình cố định.'],
                        ['Là bên thiết kế thương hiệu', 'Cần người biến bản thiết kế thành web chạy thật.'],
                        ['Làm tự do, bán hàng hoặc SEO', 'Cần người làm phần kỹ thuật và trông web về sau.'],
                    ]" />
                </div>
                <div class="col-lg-6">
                    <h2 class="mb-4">Chưa làm được khi</h2>
                    <x-line-list icon="triangle-alert" class="line-list--no" :items="[
                        ['Chưa rõ cần gì', 'Chưa biết có những trang nào, chức năng gì, lấy dữ liệu ở đâu.'],
                        ['Cần xong ngay', 'Muốn hoàn thiện liền tay trong khi chưa có nội dung và thiết kế.'],
                        ['Nhiều người cùng duyệt', 'Không có một người gom ý kiến và chốt cuối cùng.'],
                    ]" />
                </div>
            </div>
        </div>
    </section>

    <x-lead-section id="agency-contact" title="Trao đổi chính sách hợp tác" text="Cho chúng tôi biết loại dự án, cách anh chị muốn phối hợp và khối lượng dự kiến. Hai bên thống nhất rõ ai làm gì trước khi bắt đầu." need="Hợp tác Agency" />
@endsection
