@extends('layouts.master')

@section('content')
    <x-hero object="cua-so">
        <button class="btn btn-primary" type="button" data-bs-toggle="modal" data-bs-target="#consult-modal">Nhận tư vấn miễn phí <x-icon name="arrow-right" /></button>
        <a class="btn btn-outline-light" href="#du-an">Xem dự án đã làm</a>
    </x-hero>
    <x-ad-banners position="after_hero" class="container pt-4" />

    {{-- One block per group: its name stays on the left while its services scroll by. --}}
    @foreach ($groups as $group)
        <section @class(['section', 'section--soft' => $loop->even]) id="{{ $group->slug }}">
            <div class="container side-by-side">
                <div class="side-by-side__head">
                    <h2>{{ $group->name }}</h2>
                    @if ($group->description)
                        <p class="lead-text">{{ $group->description }}</p>
                    @endif
                </div>
                <ul class="price-lines">
                    @foreach ($group->services as $service)
                        @php($name = $service->card_title ?: $service->need_label)
                        <li>
                            {{-- Under the short name: the full service title, or the description when both are the same. --}}
                            <x-price-line :href="$service->url" :icon="$service->icon_class" :title="$name" :price="$service->plans->first()?->priceText()"
                                :text="$name === $service->title ? \Illuminate\Support\Str::limit((string) ($service->card_text ?: $service->description), 100, preserveWords: true) : $service->title" />
                        </li>
                    @endforeach
                    @if ($group->with_hosting_card)
                        <li><x-price-line :href="route('hosting')" icon="globe" title="Hosting, tên miền, email" text="Máy chủ, tên miền và email theo tên công ty." /></li>
                    @endif
                </ul>
            </div>
        </section>
    @endforeach

    <x-project-showcase :projects="$projects" />

    <section class="section" id="quy-trinh">
        <div class="container">
            <x-section-head title="Làm việc với chúng tôi thế nào?" lead="Năm bước, bước nào cũng nói rõ làm gì và bao giờ xong." />
            <x-steps />
        </div>
    </section>

    @if ($plans->isNotEmpty())
        <section class="section section--soft" id="bang-gia">
            <div class="container">
                <x-section-head title="Giá để anh chị tính trước" lead="Giá cuối cùng ghi trong báo giá, sau khi hai bên chốt phần việc." :href="route('pricing')" link="Xem bảng giá đầy đủ" />
                <x-plans :plans="$plans" />
            </div>
        </section>
    @endif

    @include('site.partials.agency-band')

    <section class="section" id="cau-hoi">
        <div class="container">
            <x-section-head title="Câu hỏi thường gặp" />
            <x-faq :items="[
                ['Làm một website mất bao lâu?', 'Tùy số trang và chức năng. Chốt xong yêu cầu, chúng tôi ghi rõ ngày xong từng phần trong báo giá và hợp đồng.'],
                ['Mã nguồn có được bàn giao không?', 'Có. Bàn giao những gì (mã nguồn, cơ sở dữ liệu, tài khoản) được ghi rõ trong hợp đồng.'],
                ['Chúng tôi chưa có nội dung thì sao?', 'Chúng tôi biên tập và nhập nội dung giúp theo phần đã thống nhất. Phần thêm ngoài đó được báo giá riêng trước khi làm.'],
                ['Bàn giao xong có hỗ trợ nữa không?', 'Có. Thời gian và phần việc hỗ trợ tùy dịch vụ anh chị chọn. Cần người trông web hằng tháng thì có gói bảo trì.'],
                ['Sau này muốn thêm chức năng thì sao?', 'Làm thêm được: đặt lịch, quản lý khách hàng, bán hàng, nối với phần mềm đang dùng. Chúng tôi xem web hiện tại rồi báo giá.'],
            ]" />
        </div>
    </section>

    <x-cta-banner title="Chưa biết nên bắt đầu từ đâu?" text="Kể việc anh chị đang làm, chúng tôi gợi ý cách làm vừa đủ và báo giá trước." />
@endsection
