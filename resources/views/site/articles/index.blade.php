@extends('layouts.master')

@section('content')
    <x-hero object="sach" class="page-hero--compact" />

    @if ($featured->isNotEmpty())
        <section class="section">
            <div class="container">
                <x-section-head title="Nên đọc trước" />
                <x-reads :posts="$featured" />
            </div>
        </section>
    @endif

    <section @class(['section', 'section--soft' => $featured->isNotEmpty()]) id="bai-viet">
        <div class="container">
            <x-section-head :title="$search !== '' ? 'Kết quả cho “'.$search.'”' : 'Bài viết mới nhất'" />
            @include('site.articles._filters')
            @if ($posts->isEmpty())
                <p class="empty-state">Không có bài viết phù hợp. Anh chị thử từ khác hoặc chọn danh mục khác.</p>
            @else
                <div class="row g-4 gy-5 row-cols-1 row-cols-md-2 row-cols-lg-3">
                    @foreach ($posts as $post)
                        <div class="col"><x-card.post :post="$post" /></div>
                    @endforeach
                </div>
                <div class="mt-5">{{ $posts->links('site.articles._pagination') }}</div>
            @endif
        </div>
    </section>

    <x-cta-banner title="Kiểm tra website miễn phí" text="Gửi địa chỉ website, chúng tôi đánh giá và đề xuất các hạng mục cần ưu tiên tối ưu." />
@endsection
