@extends('layouts.master')

@section('content')
    <x-hero object="hop-dung-cu" class="page-hero--compact" />

    <section class="section section--soft">
        <div class="container">
            <h2 class="visually-hidden">Danh sách công cụ</h2>
            @if ($tools->isEmpty())
                <p class="empty-state">Các công cụ đang được cập nhật.</p>
            @else
                <div class="row g-3 g-lg-4 row-cols-1 row-cols-sm-2 row-cols-lg-3">
                    @foreach ($tools as $tool)
                        <div class="col">
                            <x-feature-card :icon="$tool->icon ?: 'wrench'" :title="$tool->name" :text="$tool->description" :href="url($tool->link)" class="position-relative">
                                @if ($tool->badge)<span class="tag tag--gold position-absolute top-0 end-0 m-3">{{ $tool->badge }}</span>@endif
                            </x-feature-card>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    <x-cta-banner title="Phát triển công cụ riêng cho doanh nghiệp" text="Tính giá, đặt lịch, quản lý khách hàng theo đúng quy trình vận hành của doanh nghiệp." :secondary-href="route('services.detail', 'phan-mem')" secondary-label="Xem phần mềm theo yêu cầu" />
@endsection
