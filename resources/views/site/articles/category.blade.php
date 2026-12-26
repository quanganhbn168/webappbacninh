@extends('layouts.master')

@section('content')
    <x-hero eyebrow="Kiến thức" :title="$category->name" :lead="$category->description" :image="$category->image ? app(\App\Domain\Media\Actions\BuildResponsiveImage::class)->execute($category->image, [480, 800, 1200]) : null" :image-alt="$category->name" object="sach" class="page-hero--compact" />

    <section class="section">
        <div class="container">
            @include('site.articles._filters')
            @if ($posts->isEmpty())
                <p class="empty-state">Danh mục này chưa có bài viết.</p>
            @else
                <div class="row g-4 gy-5 row-cols-1 row-cols-md-2 row-cols-lg-3">
                    @foreach ($posts as $post)
                        <div class="col"><x-card.post :post="$post" heading="h2" /></div>
                    @endforeach
                </div>
                <div class="mt-5">{{ $posts->links('site.articles._pagination') }}</div>
            @endif
        </div>
    </section>

    <x-cta-banner title="Đọc xong muốn hỏi về web của mình?" text="Gửi địa chỉ web, chúng tôi xem giúp và chỉ ra phần nên sửa trước." />
@endsection
