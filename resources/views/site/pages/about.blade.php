@extends('layouts.master')

@section('content')
    <x-hero object="mam-cay">
        <a class="btn btn-primary" href="{{ route('projects.index') }}">Xem dự án <x-icon name="arrow-right" /></a>
        <button class="btn btn-outline-light" type="button" data-bs-toggle="modal" data-bs-target="#consult-modal">Trao đổi với chúng tôi</button>
    </x-hero>

    <section class="section">
        <div class="container side-by-side">
            <div class="side-by-side__head">
                <h2>Làm web xong, chúng tôi vẫn ở đây.</h2>
                <p class="lead-text">Nhiều nơi bàn giao xong là hết việc. Chúng tôi nhận cả phần sau đó: máy chủ, sao lưu, đăng bài, sửa lỗi và làm thêm khi anh chị cần.</p>
            </div>
            <x-line-list :items="[
                ['Làm website', 'Web công ty, web bán hàng, landing page, web theo ngành và làm lại web cũ.', 'app-window'],
                ['Trông web', 'Máy chủ, bảo trì, đăng bài, làm nội dung và SEO, tính theo tháng hoặc theo năm.', 'shield-check'],
                ['Làm cùng agency', 'Nhận phần web dưới tên của đối tác, làm từng phần hoặc trông hệ thống đang chạy.', 'handshake'],
                ['Viết phần mềm riêng', 'Quản lý khách hàng, đặt lịch, quy trình nội bộ, nối các phần mềm đang dùng với nhau.', 'cog'],
            ]" />
        </div>
    </section>

    <section class="section section--soft">
        <div class="container">
            <x-section-head title="Bốn điều chúng tôi giữ khi làm việc" />
            <div class="row g-4 row-cols-1 row-cols-sm-2 row-cols-lg-4">
                @foreach ([
                    ['target', 'Hỏi mục đích trước', 'Web để làm gì, ai xem: chốt xong rồi mới bàn tới hình thức và chức năng.'],
                    ['file-check', 'Viết ra giấy', 'Làm những gì, bao giờ xong, thế nào là đạt: thống nhất trước khi làm.'],
                    ['scale', 'Vừa đủ', 'Việc cần gọn thì làm gọn, không ép mua hệ thống lớn.'],
                    ['headset', 'Gọi là có người', 'Bàn giao rồi vẫn có số để gọi, có gói để trông web lâu dài.'],
                ] as [$icon, $title, $text])
                    <div class="col"><x-feature-card :icon="$icon" :title="$title" :text="$text" /></div>
                @endforeach
            </div>
        </div>
    </section>

    @if ($projects->isNotEmpty())
        <x-project-showcase :projects="$projects" title="Vài dự án chúng tôi đã làm" />
    @endif

    <section class="section">
        <div class="container side-by-side">
            <div class="side-by-side__head">
                <h2>Chúng tôi hay làm cho ai?</h2>
                <p class="lead-text">Chủ yếu là doanh nghiệp nhỏ và vừa: cần người làm được việc, nói chuyện trực tiếp, không dùng từ khó hiểu.</p>
                <x-object name="manh-ghep" class="object mt-4 d-none d-lg-block" loading="lazy" />
            </div>
            <x-line-list :items="[
                ['Doanh nghiệp sản xuất', 'Giới thiệu nhà máy, sản phẩm, chứng nhận, có nhiều thứ tiếng cho khách nước ngoài.', 'factory'],
                ['Thương mại và dịch vụ', 'Giới thiệu, bán hàng, nhận yêu cầu của khách và quảng bá dịch vụ.', 'store'],
                ['Giáo dục và tổ chức', 'Tuyển sinh, khóa học, thông báo, sự kiện.', 'graduation-cap'],
                ['Agency và người làm tự do', 'Cần bên làm phần kỹ thuật phía sau cho khách của mình.', 'users-round'],
            ]" />
        </div>
    </section>

    <x-cta-banner title="Kể cho chúng tôi việc anh chị cần." text="Chúng tôi gợi ý cách làm vừa đủ và báo giá trước khi bắt đầu." :secondary-href="route('projects.index')" secondary-label="Xem dự án" />
@endsection
