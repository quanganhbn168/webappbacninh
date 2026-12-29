@extends('layouts.master')

{{-- Category → service → where its prices start. Nothing is typed here: the plans are on the page of each service. --}}
@section('content')
    <x-hero object="the-gia">
        <a class="btn btn-primary" href="#bang-gia">Chọn bảng giá <x-icon name="arrow-right" /></a>
        <button class="btn btn-outline-light" type="button" data-bs-toggle="modal" data-bs-target="#consult-modal">Nhận báo giá theo yêu cầu</button>
    </x-hero>

    <div id="bang-gia">
        @foreach ($groups as $group)
            <section @class(['section', 'section--soft' => $loop->even]) id="{{ $group->slug }}">
                <div class="container side-by-side">
                    <div class="side-by-side__head">
                        <h2>{{ $group->name }}</h2>
                        @if ($group->description)
                            <p class="lead-text">{{ $group->description }}</p>
                        @endif
                        @foreach ($group->services->filter(fn ($service) => $service->quote_url) as $service)
                            <a class="btn btn-outline-dark mt-2" href="{{ $service->quote_url }}" download><x-icon name="download" /> Tải báo giá {{ \App\Support\Words::inSentence($service->name) }}</a>
                        @endforeach
                    </div>
                    <ul class="price-lines">
                        @foreach ($group->services as $service)
                            <li><x-price-line :href="$service->price_url" :icon="$service->icon_class" :title="$service->name" :price="$service->price_label"
                                :text="$service->plans->count() > 1 ? $service->plans->count().' gói: '.$service->plans->pluck('name')->implode(', ') : $service->card_line" /></li>
                        @endforeach
                    </ul>
                </div>
            </section>
        @endforeach
    </div>
    <div class="container">
        <p class="small text-muted my-4">Giá tham khảo. Chi phí thực tế, phạm vi công việc và thuế được ghi trong báo giá chính thức.</p>
    </div>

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
