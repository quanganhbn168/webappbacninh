@extends('layouts.master')

@section('content')
    {{-- 1. Hero. Its texts come from Trang → Trang chủ → Banner đầu trang. --}}
    <x-hero variant="home"
        :image="asset('images/hero-home.webp')" image-alt="Website doanh nghiệp và hạ tầng vận hành trên máy tính">
        <a class="btn btn-primary" href="#soi-loi-web">Kiểm tra sức khỏe Web miễn phí <x-icon name="arrow-right" /></a>
        <a class="btn btn-outline-dark" href="{{ route('pricing') }}">Xem bảng giá dịch vụ</a>
        <x-slot:after>
            <x-trust-row :items="[
                ['icon' => 'server', 'title' => 'Hạ tầng VPS quản trị riêng', 'text' => 'Uptime 99,9%'],
                ['icon' => 'hard-drive', 'title' => 'Sao lưu dữ liệu tự động', 'text' => 'Theo dõi lỗi 24/7'],
                ['icon' => 'headset', 'title' => 'Hỗ trợ kỹ thuật trực tiếp', 'text' => 'Xuất hóa đơn VAT đầy đủ'],
                ['icon' => 'shield-check', 'title' => 'Bàn giao toàn quyền', 'text' => 'Sở hữu mã nguồn và dữ liệu'],
            ]" />
        </x-slot:after>
    </x-hero>
    <x-ad-banners position="homepage_hero" class="container pt-4" />

    {{-- 2. Pain points --}}
    <section class="section" id="noi-dau">
        <div class="container">
            <x-section-head title="Vì sao nhiều website doanh nghiệp bỏ tiền làm xong nhưng không ra khách?" />
            <div class="row g-3 g-lg-4 row-cols-1 row-cols-md-2 row-cols-xl-4">
                @foreach ([
                    ['user-x', 'Làm xong là đứt liên lạc', 'Đơn vị cũ bàn giao xong không hỗ trợ, khi web lỗi hiển thị hoặc hết hạn SSL không biết gọi ai xử lý.'],
                    ['timer', 'Tải chậm, rớt khách chạy quảng cáo', 'Đổ ngân sách Google Ads, Facebook Ads nhưng trang tải 5–7 giây trên điện thoại khiến khách thoát trước khi xem được sản phẩm.'],
                    ['triangle-alert', 'Âm thầm mất hiển thị trên Google', 'Lỗi cấu trúc kỹ thuật, form liên hệ gửi không về email hoặc mất index trên Search Console mà chủ doanh nghiệp không hề hay biết.'],
                    ['coins', 'Tốn kém khi nuôi nhân sự IT riêng', 'Chỉ cần sửa vài dòng nội dung, thay banner hoặc cập nhật bảng giá cũng phải chờ đợi hoặc phát sinh chi phí lắt nhắt.'],
                ] as [$icon, $title, $text])
                    <div class="col"><x-feature-card :icon="$icon" :title="$title" :text="$text" /></div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- 3. Three service pillars --}}
    <section class="section section--soft" id="dich-vu">
        <div class="container">
            <x-section-head title="Ba hướng dịch vụ chính" lead="Mỗi hướng một việc rõ ràng, có thể dùng riêng hoặc kết hợp." :href="route('services.overview')" link="Xem tất cả dịch vụ" />
            <div class="row g-4 row-cols-1 row-cols-lg-3">
                @foreach ([
                    ['server', 'Hạ tầng & Bảo trì Website', 'Đóng vai trò bộ phận kỹ thuật thuê ngoài: quản trị VPS tốc độ cao, sao lưu định kỳ, giám sát Uptime 24/7, theo dõi sức khỏe Search Console và hỗ trợ chỉnh sửa nội dung hàng tháng.', route('services.detail', 'hosting-bao-tri-website'), 'Xem chi tiết gói bảo trì', 'Nổi bật'],
                    ['building-2', 'Thiết kế Website Doanh nghiệp B2B', 'Xây dựng hồ sơ năng lực trực tuyến uy tín cho công ty sản xuất, thương mại, nhà thầu và dịch vụ. Giao diện chuẩn nhận diện, cấu trúc SEO kỹ thuật và Schema đầy đủ.', $b2bService->url, 'Xem giải pháp Web B2B', null],
                    ['cloud', 'Thuê Website trọn gói (WaaS) & Landing Page', 'Tối ưu ngân sách đầu tư ban đầu với bộ khung chuẩn ngành, triển khai nhanh, bao gồm trọn gói hạ tầng và vận hành. Nhận dựng Landing Page tối ưu tỷ lệ chuyển đổi chạy quảng cáo.', $waasService->url, 'Xem giải pháp WaaS', null],
                ] as [$icon, $title, $text, $href, $label, $badge])
                    <div class="col">
                        <article @class(['price-card', 'is-featured' => $badge, 'h-100'])>
                            @if ($badge)<span class="price-card__badge">{{ $badge }}</span>@endif
                            <span class="icon-tile"><x-icon :name="$icon" /></span>
                            <h3>{{ $title }}</h3>
                            <p class="price-card__summary">{{ $text }}</p>
                            <a @class(['btn', 'mt-auto', 'btn-primary' => $badge, 'btn-outline-primary' => ! $badge]) href="{{ $href }}">{{ $label }}</a>
                        </article>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <x-ad-banners position="homepage_promo" class="container pt-5" />

    {{-- 4. Real projects only; the sample designs live in the theme block below. --}}
    @if ($projects->isNotEmpty())
        <section class="section" id="du-an">
            <div class="container">
                <x-section-head title="Dự án thực tế đã triển khai" :href="route('projects.index')" link="Xem toàn bộ hồ sơ dự án" />
                <div class="row g-4 row-cols-1 row-cols-md-2 row-cols-lg-3">
                    @foreach ($projects as $project)
                        <div class="col"><x-card.project :project="$project" /></div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- 5. Theme library, filtered by industry --}}
    @if ($themeTabs->isNotEmpty())
        <section class="section section--soft" id="kho-giao-dien">
            <div class="container">
                <x-section-head title="Kho giao diện tham khảo theo ngành" lead="Chọn nhanh bố cục phù hợp với lĩnh vực kinh doanh để triển khai gói Thuê Website trọn gói (WaaS) hoặc làm cơ sở thiết kế riêng." :href="route('themes.index')" link="Khám phá toàn bộ kho giao diện" />
                <div class="chip-list mb-4 nav" role="tablist">
                    @foreach ($themeTabs as $title => $tabThemes)
                        <button @class(['chip', 'active' => $loop->first]) type="button" role="tab" id="theme-tab-{{ $loop->index }}" data-bs-toggle="tab" data-bs-target="#theme-panel-{{ $loop->index }}" aria-controls="theme-panel-{{ $loop->index }}" aria-selected="{{ $loop->first ? 'true' : 'false' }}">{{ $title }}</button>
                    @endforeach
                </div>
                <div class="tab-content">
                    @foreach ($themeTabs as $title => $tabThemes)
                        <div @class(['tab-pane', 'fade', 'show active' => $loop->first]) id="theme-panel-{{ $loop->index }}" role="tabpanel" aria-labelledby="theme-tab-{{ $loop->index }}" tabindex="0">
                            <div class="row g-4 row-cols-1 row-cols-sm-2 row-cols-xl-4">
                                @foreach ($tabThemes as $theme)
                                    <div class="col">
                                        <article class="media-card h-100">
                                            <a class="media-card__image ratio-card" href="{{ $theme->url }}" tabindex="-1" aria-hidden="true">
                                                <x-img :src="$theme->cover" sizes="(min-width: 1200px) 25vw, (min-width: 576px) 50vw, 100vw" class="w-100 h-100 object-fit-cover" alt="{{ $theme->name }}" width="640" height="400" loading="lazy" decoding="async" />
                                            </a>
                                            <div class="media-card__body">
                                                <h3 class="h3 media-card__title"><a href="{{ $theme->url }}">{{ $theme->name }}</a></h3>
                                                <div class="d-flex flex-nowrap gap-2 mt-auto">
                                                    @if ($theme->preview_url)
                                                        <a class="btn btn-outline-dark btn-sm px-2 text-nowrap" href="{{ $theme->preview_url }}" target="_blank" rel="noopener">Xem Demo</a>
                                                    @endif
                                                    <a class="btn btn-primary btn-sm px-2 text-nowrap" href="{{ $theme->url }}#chon-mau">Dùng mẫu này</a>
                                                </div>
                                            </div>
                                        </article>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- 6. Prices: two tabs, both read from the price table in the admin --}}
    @if ($carePlans->isNotEmpty() || $websitePlans->isNotEmpty())
        <section class="section" id="bang-gia">
            <div class="container">
                <x-section-head title="Bảng giá tóm tắt" lead="Chọn nhóm dịch vụ để xem nhanh các gói." :href="route('pricing')" link="Xem chi tiết so sánh các gói" />
                @php($priceTabs = collect(['Hạ tầng & Bảo trì định kỳ' => $carePlans, 'Thiết kế Website & WaaS' => $websitePlans])->filter(fn ($plans) => $plans->isNotEmpty()))
                <div class="chip-list mb-4 nav" role="tablist">
                    @foreach ($priceTabs as $title => $plans)
                        <button @class(['chip', 'active' => $loop->first]) type="button" role="tab" id="price-tab-{{ $loop->index }}" data-bs-toggle="tab" data-bs-target="#price-panel-{{ $loop->index }}" aria-controls="price-panel-{{ $loop->index }}" aria-selected="{{ $loop->first ? 'true' : 'false' }}">{{ $title }}</button>
                    @endforeach
                </div>
                <div class="tab-content">
                    @foreach ($priceTabs as $title => $plans)
                        <div @class(['tab-pane', 'fade', 'show active' => $loop->first]) id="price-panel-{{ $loop->index }}" role="tabpanel" aria-labelledby="price-tab-{{ $loop->index }}" tabindex="0">
                            <div class="row g-4 row-cols-1 row-cols-sm-2 row-cols-xl-{{ min($plans->count(), 4) }} justify-content-center">
                                @foreach ($plans as $plan)
                                    <div class="col"><x-card.price :plan="$plan" /></div>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
                <p class="small text-muted text-center mt-4 mb-0">Đơn giá chưa bao gồm thuế VAT. Hỗ trợ ký hợp đồng và xuất hóa đơn VAT đầy đủ cho doanh nghiệp.</p>
            </div>
        </section>
    @endif

    @include('site.partials.agency-band')

    @if ($testimonials->isNotEmpty())
        <section class="section" id="danh-gia">
            <div class="container">
                <x-section-head title="Khách hàng nói về chúng tôi" />
                <div class="row g-4 row-cols-1 row-cols-md-3">
                    @foreach ($testimonials as $testimonial)
                        <div class="col"><x-card.quote :testimonial="$testimonial" /></div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <x-ad-banners position="before_articles" class="container" />

    @if ($posts->isNotEmpty())
        <section class="section" id="kien-thuc">
            <div class="container">
                <x-section-head title="Kiến thức & chia sẻ" lead="Cập nhật những bài viết hữu ích về website, marketing và chuyển đổi số." :href="route('articles.index')" link="Xem tất cả bài viết" />
                <div class="row g-4">
                    <div class="col-lg-6"><x-card.post :post="$posts->first()" variant="featured" /></div>
                    <div class="col-lg-6 d-grid gap-3">
                        @foreach ($posts->skip(1) as $post)
                            <x-card.post :post="$post" variant="row" />
                        @endforeach
                    </div>
                </div>
            </div>
        </section>
    @endif

    {{-- 7. Closing offer: the free website check --}}
    <section class="section section--dark lead-section" id="soi-loi-web">
        <div class="container">
            <div class="lead-panel">
                <div class="lead-panel__copy">
                    <h2>Website hiện tại của anh/chị đang chậm hoặc ít ra đơn?</h2>
                    <p>Gửi tên miền tại đây. Trong vòng 24 giờ, tôi sẽ kiểm tra trực tiếp tốc độ, hiển thị di động, tình trạng index Google và gửi lại một <strong>video phân tích 3 phút</strong> qua Zalo — hoàn toàn miễn phí, không ràng buộc dịch vụ.</p>
                    <div class="lead-panel__contacts">
                        <a href="tel:{{ site_config('phone_href') }}"><x-icon name="phone" /><span><small>Hotline</small><strong>{{ site_config('phone') }}</strong></span></a>
                        @if (site_config('zalo'))
                            <a href="{{ site_config('zalo') }}" target="_blank" rel="noopener"><x-icon name="brand-zalo" /><span><small>Zalo</small><strong>Nhắn Zalo</strong></span></a>
                        @endif
                        <a href="mailto:{{ site_config('email') }}"><x-icon name="mail" /><span><small>Email</small><strong class="text-break">{{ site_config('email') }}</strong></span></a>
                    </div>
                </div>
                <div class="lead-panel__form">
                    <x-audit-form id="audit-home" />
                </div>
            </div>
        </div>
    </section>
@endsection
