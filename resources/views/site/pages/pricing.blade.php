@extends('layouts.master')

{{-- The list of price tables; the plans are on the page of each group (pricing-group). --}}
@section('content')
    <x-hero object="the-gia">
        <a class="btn btn-primary" href="#bang-gia">Chọn bảng giá <x-icon name="arrow-right" /></a>
        <button class="btn btn-outline-light" type="button" data-bs-toggle="modal" data-bs-target="#consult-modal">Nhận báo giá theo yêu cầu</button>
    </x-hero>

    @if ($groups->isNotEmpty())
        <section class="section" id="bang-gia">
            <div class="container">
                <x-section-head title="Bảng giá theo dịch vụ" lead="Chọn dịch vụ để xem chi tiết và so sánh các gói." />
                <x-price-groups :groups="$groups" class="price-lines--large" />
                <p class="small text-muted mt-4 mb-0">Giá tham khảo. Chi phí thực tế, phạm vi công việc và thuế được ghi trong báo giá chính thức.</p>
            </div>
        </section>
    @endif

    <section class="section section--dark">
        <div class="container">
            <x-section-head title="Quy trình triển khai" />
            <x-steps />
        </div>
    </section>

    <section class="section">
        <div class="container">
            <x-section-head title="Câu hỏi thường gặp về chi phí" />
            <x-faq :items="\App\Http\Controllers\Frontend\PageController::PRICING_FAQS" />
        </div>
    </section>

    <x-cta-banner title="Nhận báo giá chi tiết cho dự án" text="Tư vấn miễn phí, báo giá rõ ràng theo từng hạng mục." button="Nhận báo giá" />
@endsection
