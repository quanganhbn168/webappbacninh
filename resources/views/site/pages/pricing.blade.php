@extends('layouts.master')

@section('content')
    <x-hero object="the-gia">
        <button class="btn btn-primary" type="button" data-bs-toggle="modal" data-bs-target="#consult-modal">Nhận báo giá theo yêu cầu <x-icon name="arrow-right" /></button>
        <a class="btn btn-outline-light" href="#bang-gia">Xem các gói</a>
    </x-hero>

    @if ($tabs->isNotEmpty())
        <section class="section section--soft" id="bang-gia">
            <div class="container">
                <x-section-head title="Chọn việc anh chị cần" />
                <div class="chip-list mb-4 nav" role="tablist">
                    @foreach ($tabs as $group)
                        <button @class(['chip', 'active' => $loop->first]) type="button" role="tab" id="tab-{{ $group->slug }}" data-bs-toggle="tab" data-bs-target="#plans-{{ $group->slug }}" aria-controls="plans-{{ $group->slug }}" aria-selected="{{ $loop->first ? 'true' : 'false' }}">{{ $group->name }}</button>
                    @endforeach
                </div>
                <div class="tab-content">
                    @foreach ($tabs as $group)
                        <div @class(['tab-pane', 'fade', 'show active' => $loop->first]) id="plans-{{ $group->slug }}" role="tabpanel" aria-labelledby="tab-{{ $group->slug }}" tabindex="0">
                            <x-plans :plans="$plans[$group->slug]" />
                            {{-- The landing page that sells this group, when the admin has one switched on. --}}
                            @if ($landing = $landings->get($group->slug))
                                <p class="mt-4 mb-0"><a class="link-arrow" href="{{ $landing->url() }}">Xem mẫu và cách làm: {{ $landing->name }}<x-icon name="arrow-right" /></a></p>
                            @endif
                        </div>
                    @endforeach
                </div>
                <p class="small text-muted mt-4 mb-0">Đây là giá để tính trước. Giá thực tế, phần việc và thuế được ghi trong báo giá chính thức.</p>
            </div>
        </section>
    @endif

    {{-- The three kinds of website somebody buys; renting one is a way to pay, not a fourth kind. --}}
    @php($websitePlans = $plans->get('website', collect())->take(3)->values())
    @if ($websitePlans->count() === 3)
        <section class="section">
            <div class="container">
                <x-section-head title="Ba loại website khác nhau ở đâu?" />
                @php($yes = true)
                @php($rows = [
                    ['Hợp với', ['Chạy quảng cáo', 'Doanh nghiệp vừa và nhỏ', 'Nghiệp vụ riêng']],
                    ['Thiết kế theo yêu cầu', ['Theo gói', $yes, $yes]],
                    ['Xem tốt trên điện thoại', [$yes, $yes, $yes]],
                    ['Form nhận khách', [$yes, $yes, $yes]],
                    ['Chuẩn SEO cơ bản', [$yes, $yes, $yes]],
                    ['Tính năng nâng cao', ['—', 'Theo gói', $yes]],
                    ['Nối với phần mềm khác', ['—', '—', $yes]],
                    ['Bảo mật nâng cao', ['—', '—', $yes]],
                    ['Hỗ trợ kỹ thuật', ['Theo hợp đồng', '12 tháng', 'Theo hợp đồng']],
                ])
                <div class="table-responsive">
                    <table class="table compare-table">
                        <thead>
                            <tr>
                                <th scope="col"><span class="visually-hidden">Nội dung</span></th>
                                @foreach ($websitePlans as $plan)<th scope="col">{{ $plan->name }}</th>@endforeach
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <th scope="row">Giá tham khảo</th>
                                @foreach ($websitePlans as $plan)<td class="is-price">{{ $plan->priceText() }}</td>@endforeach
                            </tr>
                            @foreach ($rows as [$label, $values])
                                <tr>
                                    <th scope="row">{{ $label }}</th>
                                    @foreach ($values as $value)
                                        <td>@if ($value === true)<x-icon name="circle-check" label="Có" />@else{{ $value }}@endif</td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    @endif

    @if ($plans->has('addon'))
        <section class="section section--soft">
            <div class="container side-by-side">
                <div class="side-by-side__head">
                    <h2>Mua thêm khi cần</h2>
                    <p class="lead-text">Có web rồi thì thêm máy chủ, tên miền, người trông web hoặc phần mềm riêng.</p>
                </div>
                <ul class="price-lines">
                    @foreach ($plans['addon'] as $addon)
                        <li><x-price-line :icon="$addon->icon ?: 'layers'" :title="$addon->name" :text="$addon->summary" :price="$addon->priceText()" /></li>
                    @endforeach
                </ul>
            </div>
        </section>
    @endif

    <section class="section section--dark">
        <div class="container">
            <x-section-head title="Từ lúc hỏi giá tới lúc có web" />
            <x-steps />
        </div>
    </section>

    <section class="section">
        <div class="container">
            <x-section-head title="Câu hỏi về chi phí" />
            <x-faq :items="\App\Http\Controllers\Frontend\PageController::PRICING_FAQS" />
        </div>
    </section>

    <x-cta-banner title="Muốn biết đúng giá cho việc của mình?" text="Kể việc cần làm, chúng tôi gửi báo giá ghi rõ từng phần." button="Nhận báo giá" />
@endsection
