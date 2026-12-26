@extends('layouts.master')

{{-- One price table: admin → Nhóm bảng giá (texts, comparison) and Bảng giá (plans). --}}
@section('content')
    <x-hero :title="$group->page_title" :lead="$group->summary" object="the-gia">
        <button class="btn btn-primary" type="button" data-bs-toggle="modal" data-bs-target="#consult-modal">Nhận báo giá <x-icon name="arrow-right" /></button>
        @if ($comparison)
            <a class="btn btn-outline-light" href="#so-sanh">So sánh các gói</a>
        @endif
    </x-hero>

    <section class="section section--soft" id="cac-goi">
        @php($single = $group->plans->count() === 1)
        <div @class(['container', 'side-by-side offer' => $single])>
            @unless ($single)
                <x-plans :plans="$group->plans" />
            @endunless
            <div @class(['side-by-side__head' => $single])>
                @if ($single)
                    <h2>Chi tiết gói dịch vụ</h2>
                @endif
                {{-- The landing page that sells this group, when the admin has one switched on. --}}
                @if ($landing)
                    <p class="mt-4 mb-0"><a class="link-arrow" href="{{ $landing->url() }}">Xem giới thiệu và mẫu: {{ $landing->name }} <x-icon name="arrow-right" /></a></p>
                @endif
                <p class="small text-muted mt-4 mb-0">Giá tham khảo. Chi phí thực tế, phạm vi công việc và thuế được ghi trong báo giá chính thức.</p>
            </div>
            @if ($single)
                <x-plans :plans="$group->plans" />
            @endif
        </div>
    </section>

    @if ($comparison)
        <section class="section" id="so-sanh">
            <div class="container">
                <x-section-head title="So sánh các gói" />
                <div class="table-responsive">
                    <table class="table compare-table" style="--columns: {{ $comparison['plans']->count() }}">
                        <thead>
                            <tr>
                                <th scope="col"><span class="visually-hidden">Nội dung</span></th>
                                @foreach ($comparison['plans'] as $plan)<th scope="col">{{ $plan->name }}</th>@endforeach
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <th scope="row">Giá</th>
                                @foreach ($comparison['plans'] as $plan)<td class="is-price">{{ $plan->priceText() }}</td>@endforeach
                            </tr>
                            @foreach ($comparison['rows'] as $row)
                                <tr>
                                    <th scope="row">{{ $row['label'] }}</th>
                                    @foreach ($row['cells'] as $cell)
                                        <td>@if ($cell === true)<x-icon name="circle-check" label="Có" />@else{{ $cell ?? '—' }}@endif</td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    @endif

    @if ($extras->isNotEmpty())
        <section class="section section--soft" id="mua-them">
            <div class="container side-by-side">
                <div class="side-by-side__head">
                    <h2>Dịch vụ bổ sung</h2>
                    <p class="lead-text">Đăng ký thêm theo nhu cầu, không bắt buộc.</p>
                </div>
                <ul class="price-lines">
                    @foreach ($extras as $extra)
                        <li><x-price-line :href="$extra->rowUrl()" :icon="$extra->icon ?: 'layers'" :title="$extra->name" :text="$extra->summary" :price="$extra->rowPrice()" /></li>
                    @endforeach
                </ul>
            </div>
        </section>
    @endif

    @if ($others->isNotEmpty())
        <section class="section section--dark" id="bang-gia-khac">
            <div class="container side-by-side">
                <div class="side-by-side__head">
                    <h2>Bảng giá dịch vụ khác</h2>
                </div>
                <x-price-groups :groups="$others" />
            </div>
        </section>
    @endif

    <x-cta-banner title="Nhận báo giá chi tiết cho dự án" text="Tư vấn miễn phí, báo giá rõ ràng theo từng hạng mục." button="Nhận báo giá" />
@endsection
