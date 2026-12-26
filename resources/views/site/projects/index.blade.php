@extends('layouts.master')

@section('content')
    @php($showcase = ! $seoPage?->bannerImage)
    <x-hero @class(['page-hero--showcase' => $showcase])>
        <a class="btn btn-primary" href="#du-an">Xem các dự án <x-icon name="arrow-right" /></a>
        <button class="btn btn-outline-light" type="button" data-bs-toggle="modal" data-bs-target="#consult-modal">Trao đổi dự án của tôi</button>
        <x-slot:aside>
            @if ($showcase)
                <x-showcase />
            @endif
        </x-slot:aside>
    </x-hero>

    <section class="section" id="du-an">
        <div class="container" data-catalog>
            <x-section-head title="Tất cả dự án" />
            @if ($categories->count() > 1)
                <div class="chip-list mb-4" role="group" aria-label="Lọc dự án">
                    <button class="chip active" type="button" data-catalog-filter="all" aria-pressed="true">Tất cả</button>
                    @foreach ($categories as $category)
                        <button class="chip" type="button" data-catalog-filter="{{ $category->slug }}" aria-pressed="false">{{ $category->name }}</button>
                    @endforeach
                </div>
            @endif
            <div class="project-grid">
                @foreach ($projects as $project)
                    <div data-catalog-item data-categories="{{ $project->category_slug }}" data-title="{{ $project->title }}">
                        <x-card.project :project="$project" />
                    </div>
                @endforeach
            </div>
            <p class="empty-state mt-4" data-catalog-empty @if ($projects->isNotEmpty()) hidden @endif>Danh mục này chưa có dự án.</p>
        </div>
    </section>

    <section class="section section--soft">
        <div class="container">
            <x-section-head title="Tiêu chuẩn trong mỗi dự án" />
            <div class="row g-4 row-cols-1 row-cols-sm-2 row-cols-lg-4">
                @foreach ([
                    ['palette', 'Thiết kế theo ngành', 'Giao diện thể hiện đúng lĩnh vực và nhận diện thương hiệu.'],
                    ['mouse-pointer-click', 'Dễ quản trị', 'Chủ động cập nhật nội dung, hình ảnh mà không cần kiến thức kỹ thuật.'],
                    ['layers', 'Dễ mở rộng', 'Bổ sung đặt lịch, bán hàng hoặc tích hợp phần mềm trên nền tảng sẵn có.'],
                    ['handshake', 'Hỗ trợ lâu dài', 'Xử lý sự cố, tối ưu và cập nhật sau khi bàn giao.'],
                ] as [$icon, $title, $text])
                    <div class="col"><x-feature-card :icon="$icon" :title="$title" :text="$text" /></div>
                @endforeach
            </div>
        </div>
    </section>

    <x-cta-banner title="Triển khai dự án tương tự cho doanh nghiệp" text="Gửi dự án tham khảo và nhu cầu, chúng tôi tư vấn giải pháp và báo giá miễn phí." />
@endsection
