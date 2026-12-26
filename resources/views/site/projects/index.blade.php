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
            <x-section-head title="Dự án nào cũng làm đủ bốn việc" />
            <div class="row g-4 row-cols-1 row-cols-sm-2 row-cols-lg-4">
                @foreach ([
                    ['palette', 'Đúng ngành', 'Nhìn vào là biết làm nghề gì, bán gì.'],
                    ['mouse-pointer-click', 'Dễ tự sửa', 'Người không rành máy tính vẫn thay được chữ và ảnh.'],
                    ['layers', 'Thêm được về sau', 'Cần đặt lịch, bán hàng hay nối phần mềm thì làm tiếp trên web cũ.'],
                    ['handshake', 'Có người trông', 'Hỏng, chậm hay cần sửa đều có số để gọi.'],
                ] as [$icon, $title, $text])
                    <div class="col"><x-feature-card :icon="$icon" :title="$title" :text="$text" /></div>
                @endforeach
            </div>
        </div>
    </section>

    <x-cta-banner title="Thấy dự án giống việc của mình?" text="Gửi tên dự án cho chúng tôi, kèm việc anh chị cần. Chúng tôi báo cách làm và giá." />
@endsection
