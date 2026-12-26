@extends('layouts.master')

{{-- A category: its services with where their prices start, then the other categories. --}}
@section('content')
    <x-hero eyebrow="Dịch vụ" :title="$category->name" :lead="$category->description" :object="$category->services->first()->object_name">
        <button class="btn btn-primary" type="button" data-bs-toggle="modal" data-bs-target="#consult-modal" data-consult-need="{{ $category->name }}">Nhận tư vấn miễn phí <x-icon name="arrow-right" /></button>
        @if ($category->shows_themes)
            <a class="btn btn-outline-light" href="{{ route('themes.index') }}">Xem kho giao diện</a>
        @endif
    </x-hero>

    <section class="section" id="dich-vu">
        <div class="container">
            <x-section-head title="Chọn dịch vụ phù hợp" lead="Mỗi dịch vụ có trang riêng: hạng mục, quy trình và bảng giá các gói." />
            <ul class="price-lines price-lines--large">
                @foreach ($category->services as $service)
                    <li><x-price-line :href="$service->url" :icon="$service->icon_class" :title="$service->name" :text="$service->card_line" :price="$service->price_label" /></li>
                @endforeach
            </ul>
        </div>
    </section>

    @if ($projects->isNotEmpty())
        <x-project-showcase :projects="$projects" title="Dự án đã triển khai" />
    @endif

    @if ($others->isNotEmpty())
        <section class="section section--soft" id="danh-muc-khac">
            <div class="container side-by-side">
                <div class="side-by-side__head">
                    <h2>Danh mục dịch vụ khác</h2>
                </div>
                <ul class="price-lines">
                    @foreach ($others as $other)
                        <li><x-price-line :href="$other->url" :icon="$other->services->first()->icon_class" :title="$other->name" :text="$other->description" /></li>
                    @endforeach
                </ul>
            </div>
        </section>
    @endif

    <x-lead-section id="tu-van" :title="'Tư vấn '.\App\Support\Words::inSentence($category->name)" text="Để lại thông tin về ngành nghề và nhu cầu, chúng tôi liên hệ tư vấn miễn phí, đề xuất giải pháp, tiến độ và chi phí cụ thể." :need="$category->name" />
@endsection
