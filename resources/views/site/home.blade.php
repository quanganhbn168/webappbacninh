@extends('layouts.master')

@section('content')
    {{--
        1. Hero. Its texts come from Trang → Trang chủ → Banner đầu trang. A picture chosen there
        takes the place of the running websites.
    --}}
    @php($showcase = ! $seoPage?->bannerImage)
    <x-hero id="dau-trang" @class(['page-hero--showcase' => $showcase])>
        <a class="btn btn-primary" href="#soi-loi-web">Kiểm tra web miễn phí <x-icon name="arrow-right" /></a>
        <a class="btn btn-outline-light" href="{{ route('pricing') }}">Xem bảng giá</a>
        <x-slot:aside>
            @if ($showcase)
                <x-showcase />
            @endif
        </x-slot:aside>
        <x-slot:after>
            <x-trust-row :items="[
                ['icon' => 'server', 'title' => 'Vận hành ổn định', 'text' => 'Trực tiếp quản trị máy chủ'],
                ['icon' => 'hard-drive', 'title' => 'Sao lưu tự động', 'text' => 'Giám sát sự cố 24/7'],
                ['icon' => 'headset', 'title' => 'Hỗ trợ kỹ thuật trực tiếp', 'text' => 'Xuất hóa đơn VAT đầy đủ'],
                ['icon' => 'shield-check', 'title' => 'Toàn quyền sở hữu website', 'text' => 'Bàn giao mã nguồn và dữ liệu'],
            ]" />
        </x-slot:after>
    </x-hero>
    <x-ad-banners position="homepage_hero" class="container pt-4" />

    {{-- 2. Pain points, each with what we do about it --}}
    <section class="section" id="noi-dau">
        <div class="container side-by-side">
            <div class="side-by-side__head">
                <h2>Vì sao nhiều website doanh nghiệp chưa mang lại khách hàng?</h2>
                <x-object name="dien-thoai-ban" alt="Điện thoại bàn bị nhấc máy, không có ai nghe" class="object pains__image" loading="lazy" />
            </div>
            <ol class="pains__list">
                @foreach ([
                    ['Không được hỗ trợ sau bàn giao', 'Website gặp lỗi, tên miền hết hạn nhưng không liên hệ được đơn vị thiết kế.', 'Hotline kỹ thuật trực tiếp, hỗ trợ xuyên suốt sau bàn giao.'],
                    ['Tốn ngân sách quảng cáo, tỷ lệ thoát cao', 'Trang tải 5–7 giây trên điện thoại, khách hàng rời đi trước khi xem sản phẩm.', 'Giao diện ưu tiên di động, tối ưu hình ảnh và tốc độ tải.'],
                    ['Mất thứ hạng Google mà không biết', 'Trang rớt khỏi kết quả tìm kiếm, form liên hệ ngừng gửi thông báo, nhiều tháng sau mới phát hiện.', 'Gói bảo trì có theo dõi website trên Google Search Console.'],
                    ['Cập nhật nội dung chậm và tốn phí', 'Đổi bảng giá, thay hình ảnh cũng phải chờ đợi và phát sinh chi phí.', 'Chủ động cập nhật trong trang quản trị, hoặc để chúng tôi thực hiện theo gói.'],
                ] as [$pain, $detail, $answer])
                    <li class="pain">
                        <h3>{{ $pain }}</h3>
                        <p>{{ $detail }}</p>
                        <p class="pain__answer"><x-icon name="check" /> {{ $answer }}</p>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    {{-- 3. Three service pillars --}}
    <section class="section section--soft" id="dich-vu">
        <div class="container">
            <x-section-head title="Dịch vụ chính" lead="Đăng ký riêng từng dịch vụ hoặc kết hợp thành giải pháp trọn gói." :href="route('services.overview')" link="Xem tất cả dịch vụ" />
            <div class="pillars">
                <article class="pillar pillar--build">
                    <div class="pillar__copy">
                        <h3>Thiết kế website doanh nghiệp</h3>
                        <p>Dành cho doanh nghiệp sản xuất, thương mại, xây dựng và dịch vụ. Thể hiện rõ năng lực, tăng nhận diện thương hiệu và chuyển đổi khách truy cập thành khách hàng liên hệ.</p>
                        <a class="btn btn-primary" href="{{ $b2bService->url }}">Xem dịch vụ thiết kế website <x-icon name="arrow-right" /></a>
                    </div>
                    <div class="pillar__screen">
                        <img src="{{ asset('images/showcase/cnetpos-800.webp') }}" srcset="{{ asset('images/showcase/cnetpos-800.webp') }} 800w, {{ asset('images/showcase/cnetpos.webp') }} 1200w" sizes="(min-width: 992px) 600px, 92vw" alt="Website CNETPOS do chúng tôi thiết kế" width="1200" height="2250" loading="lazy" decoding="async">
                    </div>
                </article>
                <article class="pillar pillar--care">
                    <img class="pillar__photo" src="{{ asset('images/home/may-chu-dem.webp') }}" alt="" width="1200" height="800" loading="lazy" decoding="async">
                    <div class="pillar__copy">
                        <h3>Quản trị và bảo trì website</h3>
                        <p>Quản trị máy chủ, sao lưu dữ liệu, xử lý sự cố và cập nhật nội dung hằng tháng.</p>
                        <a class="btn btn-outline-light" href="{{ route('services.detail', 'hosting-bao-tri-website') }}">Xem gói bảo trì</a>
                    </div>
                </article>
                <article class="pillar pillar--rent">
                    <div class="pillar__copy">
                        <h3>Thuê website, thiết kế landing page</h3>
                        <p>Có website ngay mà không cần đầu tư lớn ban đầu: chi phí theo tháng, đã gồm hosting và quản trị. Nhận thiết kế landing page cho chiến dịch quảng cáo.</p>
                        <a class="btn btn-dark" href="{{ $waasService->url }}">Xem gói thuê website</a>
                    </div>
                </article>
            </div>
        </div>
    </section>

    <x-ad-banners position="homepage_promo" class="container pt-5" />

    {{-- 4. Real projects only; the sample designs live in the theme block below. --}}
    @if ($projects->isNotEmpty())
        <section class="section section--dark" id="du-an">
            <div class="container">
                <x-section-head title="Dự án thực tế đã triển khai" :href="route('projects.index')" link="Xem tất cả dự án" />
                <div class="works">
                    @foreach ($projects as $project)
                        <x-card.project :project="$project" :meta="false" :limit="95" :sizes="$loop->first ? '(min-width: 992px) 660px, 92vw' : '(min-width: 992px) 440px, 92vw'" />
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- 5. Theme library by industry: themes that can be tried show their picture, the others are lines. --}}
    @if ($themeTabs->isNotEmpty())
        <section class="section" id="kho-giao-dien">
            <div class="container">
                <x-section-head title="Kho giao diện theo ngành" lead="Triển khai theo mẫu có sẵn hoặc dùng làm cơ sở để thiết kế riêng." :href="route('themes.index')" link="Xem toàn bộ kho giao diện" />
                <div class="chip-list mb-4 nav" role="tablist">
                    @foreach ($themeTabs as $title => $tabThemes)
                        <button @class(['chip', 'active' => $loop->first]) type="button" role="tab" id="theme-tab-{{ $loop->index }}" data-bs-toggle="tab" data-bs-target="#theme-panel-{{ $loop->index }}" aria-controls="theme-panel-{{ $loop->index }}" aria-selected="{{ $loop->first ? 'true' : 'false' }}">{{ $title }}</button>
                    @endforeach
                </div>
                <div class="tab-content">
                    @foreach ($themeTabs as $title => $tabThemes)
                        <div @class(['tab-pane', 'fade', 'show active' => $loop->first]) id="theme-panel-{{ $loop->index }}" role="tabpanel" aria-labelledby="theme-tab-{{ $loop->index }}" tabindex="0">
                            @php([$live, $lines] = $tabThemes->partition(fn ($theme) => filled($theme->preview_url)))
                            <div @class(['designs', 'designs--one' => $live->count() < 2, 'designs--many' => $live->count() > 1])>
                                @foreach (array_filter(['live' => $live, 'lines' => $lines], fn ($group) => $group->isNotEmpty()) as $kind => $group)
                                    <div class="designs__{{ $kind }}">
                                        @foreach ($group as $theme)
                                            <article @class(['design', 'design--live' => $kind === 'live'])>
                                                @if ($kind === 'live')
                                                    <a class="design__image" href="{{ $theme->url }}" tabindex="-1" aria-hidden="true">
                                                        <x-theme-picture :theme="$theme" sizes="(min-width: 992px) 600px, 92vw" />
                                                    </a>
                                                @endif
                                                <h3><a href="{{ $theme->url }}">{{ $theme->name }}</a></h3>
                                                <div class="design__links">
                                                    @if ($kind === 'live')
                                                        <a href="{{ $theme->preview_url }}" target="_blank" rel="noopener">Mở xem thử <x-icon name="arrow-up-right" /></a>
                                                    @endif
                                                    <a href="{{ $theme->url }}#chon-mau">Dùng mẫu này <x-icon name="arrow-right" /></a>
                                                </div>
                                            </article>
                                        @endforeach
                                    </div>
                                @endforeach
                                @if ($live->isEmpty())
                                    <div class="designs__ask">
                                        <p>Anh chị đã có website tham khảo? Chúng tôi thiết kế theo phong cách đó, phù hợp với ngành và thương hiệu của doanh nghiệp.</p>
                                        <button class="btn btn-dark" type="button" data-bs-toggle="modal" data-bs-target="#consult-modal">Gửi website tham khảo</button>
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- 6. Prices: two tabs, both read from the price table in the admin --}}
    @if ($carePlans->isNotEmpty() || $websitePlans->isNotEmpty())
        <section class="section section--soft" id="bang-gia">
            <div class="container">
                <x-section-head title="Bảng giá dịch vụ" :href="route('pricing')" link="Xem toàn bộ bảng giá" />
                @php($priceTabs = collect(['Bảo trì website' => $carePlans, 'Thiết kế và thuê website' => $websitePlans])->filter(fn ($plans) => $plans->isNotEmpty()))
                <div class="chip-list mb-4 nav" role="tablist">
                    @foreach ($priceTabs as $title => $plans)
                        <button @class(['chip', 'active' => $loop->first]) type="button" role="tab" id="price-tab-{{ $loop->index }}" data-bs-toggle="tab" data-bs-target="#price-panel-{{ $loop->index }}" aria-controls="price-panel-{{ $loop->index }}" aria-selected="{{ $loop->first ? 'true' : 'false' }}">{{ $title }}</button>
                    @endforeach
                </div>
                <div class="tab-content">
                    @foreach ($priceTabs as $title => $plans)
                        <div @class(['tab-pane', 'fade', 'show active' => $loop->first]) id="price-panel-{{ $loop->index }}" role="tabpanel" aria-labelledby="price-tab-{{ $loop->index }}" tabindex="0">
                            <x-plans :plans="$plans" details />
                        </div>
                    @endforeach
                </div>
                <p class="small text-muted mt-4 mb-0">Giá chưa bao gồm thuế VAT. Có ký hợp đồng và xuất hóa đơn VAT đầy đủ.</p>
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
                <x-section-head title="Kiến thức website cho doanh nghiệp" :href="route('articles.index')" link="Xem tất cả bài viết" />
                <x-reads :posts="$posts" />
            </div>
        </section>
    @endif

    {{-- 7. Closing offer: the free website check --}}
    <section class="section section--dark lead-section" id="soi-loi-web">
        <div class="container closing">
            <div>
                <h2>Website tải chậm, ít chuyển đổi? Nhận kiểm tra miễn phí.</h2>
                <p class="closing__lead">Trong vòng 24 giờ, chúng tôi kiểm tra tốc độ tải, khả năng hiển thị trên di động và trên Google, sau đó gửi <strong>video phân tích 3 phút</strong> qua Zalo. Miễn phí, không ràng buộc.</p>
                <x-contacts />
            </div>
            <div class="closing__form">
                <x-audit-form id="audit-home" />
            </div>
        </div>
    </section>
@endsection
