@extends('layouts.master')

@section('content')
    <x-hero object="manh-ghep">
        <a class="btn btn-primary" href="#mo-hinh">Xem hình thức hợp tác <x-icon name="arrow-right" /></a>
        <a class="btn btn-outline-light" href="#agency-contact">Trao đổi dự án</a>
        <x-slot:after>
            <x-trust-row :items="[
                ['icon' => 'handshake', 'title' => 'Không tranh khách hàng', 'text' => 'Khách hàng thuộc về đối tác'],
                ['icon' => 'eye-off', 'title' => 'White-label', 'text' => 'Triển khai dưới thương hiệu của agency'],
                ['icon' => 'list-checks', 'title' => 'Phạm vi rõ ràng', 'text' => 'Thống nhất tiêu chí nghiệm thu từ đầu'],
                ['icon' => 'messages-square', 'title' => 'Báo cáo tiến độ đều đặn', 'text' => 'Trao đổi trực tiếp với đội kỹ thuật'],
            ]" />
        </x-slot:after>
    </x-hero>

    <section class="section" id="mo-hinh">
        <div class="container side-by-side">
            <div class="side-by-side__head">
                <h2>Hình thức hợp tác</h2>
                <p class="lead-text">Linh hoạt theo nhu cầu của agency và quy mô từng dự án.</p>
            </div>
            <x-line-list :items="[
                ['Giới thiệu khách hàng', 'Agency kết nối, chúng tôi tư vấn, triển khai và báo cáo tiến độ theo thỏa thuận.', 'users-round'],
                ['White-label', 'Agency đứng tên và làm việc với khách hàng, chúng tôi phụ trách kỹ thuật.', 'eye-off'],
                ['Đồng triển khai', 'Agency phụ trách chiến lược, nội dung hoặc thiết kế, chúng tôi phụ trách lập trình.', 'handshake'],
                ['Nhận từng hạng mục', 'Giao diện, trang quản trị, landing page, tích hợp phần mềm, sửa lỗi hoặc bảo trì website.', 'puzzle'],
            ]" />
        </div>
    </section>

    <section class="section section--soft">
        <div class="container">
            <x-section-head title="Hạng mục triển khai" lead="Nhận trọn dự án hoặc theo từng hạng mục, từng giai đoạn." />
            <x-line-list grid :items="[
                ['Website doanh nghiệp', 'Giao diện, trang quản trị, dịch vụ, dự án, bài viết, đa ngôn ngữ.', 'building-2'],
                ['Website bán hàng', 'Sản phẩm, giỏ hàng, đặt hàng, thanh toán và vận chuyển.', 'shopping-cart'],
                ['Landing page', 'Trang quảng cáo, form thu lead, đo lường chuyển đổi.', 'app-window'],
                ['Tích hợp hệ thống', 'Zalo OA, CRM, cổng thanh toán, dữ liệu và API bên thứ ba.', 'plug'],
                ['Sửa lỗi và bảo trì', 'Tiếp nhận hệ thống sẵn có, xử lý lỗi và bảo trì định kỳ.', 'wrench'],
                ['Tính năng theo yêu cầu', 'Quản trị, biểu mẫu, báo cáo số liệu, quy trình nghiệp vụ.', 'puzzle'],
            ]" />
        </div>
    </section>

    <section class="section section--dark">
        <div class="container side-by-side">
            <div class="side-by-side__head">
                <h2>Quy trình phối hợp</h2>
                <p class="lead-text">Mỗi dự án đều cần yêu cầu cụ thể, một đầu mối phụ trách và tiêu chí nghiệm thu trước khi bắt đầu.</p>
            </div>
            <x-service.timeline :items="[
                ['Tiếp nhận yêu cầu', 'Mục tiêu, sơ đồ trang, bản thiết kế, tính năng và thời hạn.'],
                ['Đánh giá khả thi', 'Phản hồi phương án, rủi ro kỹ thuật và dữ liệu còn thiếu.'],
                ['Báo giá và tiến độ', 'Chia theo giai đoạn, hạng mục và điều kiện nghiệm thu.'],
                ['Triển khai và bàn giao', 'Báo cáo tiến độ, kiểm thử và hỗ trợ sau bàn giao.'],
            ]" />
        </div>
    </section>

    <section class="section">
        <div class="container">
            <div class="row gy-5 gx-lg-5">
                <div class="col-lg-6">
                    <h2 class="mb-4">Phù hợp với</h2>
                    <x-line-list icon="circle-check" :items="[
                        ['Agency marketing, truyền thông', 'Có khách hàng cần website nhưng không duy trì đội lập trình cố định.'],
                        ['Studio thiết kế thương hiệu', 'Cần đối tác lập trình từ bản thiết kế.'],
                        ['Freelancer, đơn vị bán hàng hoặc SEO', 'Cần đội kỹ thuật triển khai và bảo trì website.'],
                    ]" />
                </div>
                <div class="col-lg-6">
                    <h2 class="mb-4">Chưa phù hợp khi</h2>
                    <x-line-list icon="triangle-alert" class="line-list--no" :items="[
                        ['Yêu cầu chưa rõ ràng', 'Chưa xác định sơ đồ trang, tính năng và nguồn dữ liệu.'],
                        ['Tiến độ quá gấp', 'Cần hoàn thiện ngay khi chưa có nội dung và thiết kế.'],
                        ['Không có đầu mối phê duyệt', 'Nhiều người góp ý nhưng không có người quyết định cuối cùng.'],
                    ]" />
                </div>
            </div>
        </div>
    </section>

    <x-lead-section id="agency-contact" title="Trao đổi chính sách hợp tác" text="Gửi loại dự án, hình thức phối hợp mong muốn và khối lượng dự kiến. Hai bên thống nhất rõ trách nhiệm trước khi triển khai." need="Hợp tác Agency" />
@endsection
