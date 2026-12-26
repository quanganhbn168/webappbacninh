@extends('layouts.master')

@section('content')
    <x-hero object="mam-cay">
        <a class="btn btn-primary" href="{{ route('projects.index') }}">Xem dự án <x-icon name="arrow-right" /></a>
        <button class="btn btn-outline-light" type="button" data-bs-toggle="modal" data-bs-target="#consult-modal">Trao đổi với chúng tôi</button>
    </x-hero>

    <section class="section">
        <div class="container side-by-side">
            <div class="side-by-side__head">
                <h2>Đồng hành cả sau khi bàn giao</h2>
                <p class="lead-text">Bàn giao website mới là bước khởi đầu. Chúng tôi tiếp tục quản trị máy chủ, sao lưu, cập nhật nội dung, xử lý sự cố và nâng cấp khi doanh nghiệp phát triển.</p>
            </div>
            <x-line-list :items="[
                ['Thiết kế website', 'Website doanh nghiệp, bán hàng, landing page, website theo ngành và thiết kế lại website cũ.', 'app-window'],
                ['Quản trị và bảo trì', 'Máy chủ, bảo trì, cập nhật nội dung và SEO, chi phí theo tháng hoặc theo năm.', 'shield-check'],
                ['Hợp tác agency', 'Triển khai dưới thương hiệu đối tác, nhận từng hạng mục hoặc bảo trì hệ thống sẵn có.', 'handshake'],
                ['Phần mềm theo yêu cầu', 'Quản lý khách hàng, đặt lịch, quy trình nội bộ, tích hợp các phần mềm đang sử dụng.', 'cog'],
            ]" />
        </div>
    </section>

    <section class="section section--soft">
        <div class="container">
            <x-section-head title="Nguyên tắc làm việc" />
            <div class="row g-4 row-cols-1 row-cols-sm-2 row-cols-lg-4">
                @foreach ([
                    ['target', 'Bắt đầu từ mục tiêu', 'Xác định mục đích và đối tượng khách hàng trước khi bàn về giao diện, tính năng.'],
                    ['file-check', 'Minh bạch phạm vi', 'Hạng mục, tiến độ và tiêu chí nghiệm thu được thống nhất bằng văn bản.'],
                    ['scale', 'Đúng nhu cầu', 'Đề xuất giải pháp vừa đủ, không bán thêm tính năng không cần thiết.'],
                    ['headset', 'Hỗ trợ lâu dài', 'Hotline kỹ thuật sau bàn giao, có gói bảo trì định kỳ.'],
                ] as [$icon, $title, $text])
                    <div class="col"><x-feature-card :icon="$icon" :title="$title" :text="$text" /></div>
                @endforeach
            </div>
        </div>
    </section>

    @if ($projects->isNotEmpty())
        <x-project-showcase :projects="$projects" title="Dự án tiêu biểu" />
    @endif

    <section class="section">
        <div class="container side-by-side">
            <div class="side-by-side__head">
                <h2>Khách hàng của chúng tôi</h2>
                <p class="lead-text">Chủ yếu là doanh nghiệp vừa và nhỏ cần một đối tác kỹ thuật làm việc trực tiếp, trao đổi dễ hiểu.</p>
                <x-object name="manh-ghep" class="object mt-4 d-none d-lg-block" loading="lazy" />
            </div>
            <x-line-list :items="[
                ['Doanh nghiệp sản xuất', 'Giới thiệu nhà máy, sản phẩm, chứng nhận, hỗ trợ đa ngôn ngữ cho khách hàng quốc tế.', 'factory'],
                ['Thương mại và dịch vụ', 'Giới thiệu doanh nghiệp, bán hàng, tiếp nhận yêu cầu và quảng bá dịch vụ.', 'store'],
                ['Giáo dục và tổ chức', 'Tuyển sinh, khóa học, thông báo, sự kiện.', 'graduation-cap'],
                ['Agency và freelancer', 'Cần đối tác triển khai kỹ thuật cho khách hàng của mình.', 'users-round'],
            ]" />
        </div>
    </section>

    <x-cta-banner title="Tư vấn giải pháp website miễn phí" text="Trao đổi nhu cầu, nhận đề xuất phù hợp và báo giá chi tiết trước khi triển khai." :secondary-href="route('projects.index')" secondary-label="Xem dự án" />
@endsection
