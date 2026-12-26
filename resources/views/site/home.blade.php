@extends('layouts.master')

@section('content')
    {{--
        1. Hero. Its texts come from Trang → Trang chủ → Banner đầu trang. A picture chosen there
        takes the place of the running websites, on the light background made for pictures.
    --}}
    @php($showcase = ! $seoPage?->bannerImage)
    <x-hero variant="home" id="dau-trang" @class(['page-hero--showcase' => $showcase])>
        <a class="btn btn-primary" href="#soi-loi-web">Kiểm tra web miễn phí <x-icon name="arrow-right" /></a>
        <a @class(['btn', 'btn-outline-light' => $showcase, 'btn-outline-dark' => ! $showcase]) href="{{ route('pricing') }}">Xem bảng giá</a>
        <x-slot:aside>
            @if ($showcase)
                <x-showcase :sites="$showcaseSites" />
            @endif
        </x-slot:aside>
        <x-slot:after>
            <x-trust-row :items="[
                ['icon' => 'server', 'title' => 'Web chạy ổn định', 'text' => 'Máy chủ do chúng tôi tự quản lý'],
                ['icon' => 'hard-drive', 'title' => 'Tự động sao lưu', 'text' => 'Theo dõi lỗi cả ngày lẫn đêm'],
                ['icon' => 'headset', 'title' => 'Có người hỗ trợ trực tiếp', 'text' => 'Xuất hóa đơn VAT đầy đủ'],
                ['icon' => 'shield-check', 'title' => 'Web là của anh chị', 'text' => 'Bàn giao mã nguồn và dữ liệu'],
            ]" />
        </x-slot:after>
    </x-hero>
    <x-ad-banners position="homepage_hero" class="container pt-4" />

    {{-- 2. Pain points, each with what we do about it --}}
    <section class="section" id="noi-dau">
        <div class="container pains">
            <div class="pains__head">
                <h2>Vì sao nhiều website doanh nghiệp bỏ tiền làm xong nhưng không ra khách?</h2>
                <img class="pains__image" src="{{ asset('images/home/goi-khong-nghe.webp') }}" alt="Điện thoại bàn bị nhấc máy, không có ai nghe" width="800" height="1000" loading="lazy" decoding="async">
            </div>
            <ol class="pains__list">
                @foreach ([
                    ['Làm xong là mất hút', 'Web lỗi, tên miền hết hạn, gọi bên làm cũ thì chẳng ai nghe máy.', 'Có số gọi trực tiếp, bàn giao rồi vẫn có người hỗ trợ.'],
                    ['Khách bấm quảng cáo rồi thoát', 'Tiền quảng cáo vẫn mất, mà trang tải 5–7 giây trên điện thoại, khách đi trước khi kịp xem hàng.', 'Trang làm cho điện thoại trước, ảnh nhẹ, mở nhanh.'],
                    ['Biến mất khỏi Google mà không hay', 'Trang rớt khỏi kết quả tìm kiếm, khách điền form mà tin không về, mấy tháng sau mới biết.', 'Gói bảo trì có theo dõi tình trạng web trên Google.'],
                    ['Sửa vài chữ cũng phải chờ', 'Đổi bảng giá, thay tấm ảnh cũng thêm ngày, thêm tiền.', 'Anh chị tự sửa trong trang quản trị, hoặc nhắn chúng tôi sửa giúp theo gói.'],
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
            <x-section-head title="Ba việc chúng tôi làm" lead="Dùng riêng từng việc hay gộp lại đều được." :href="route('services.overview')" link="Xem tất cả dịch vụ" />
            <div class="pillars">
                <article class="pillar pillar--build">
                    <div class="pillar__copy">
                        <h3>Thiết kế website doanh nghiệp</h3>
                        <p>Cho công ty sản xuất, thương mại, nhà thầu và dịch vụ. Khách vào là biết anh chị làm gì, mạnh ở đâu và để lại số ngay trên trang.</p>
                        <a class="btn btn-primary" href="{{ $b2bService->url }}">Xem cách làm web <x-icon name="arrow-right" /></a>
                    </div>
                    <div class="pillar__screen">
                        <img src="{{ asset('images/showcase/cnetpos-800.webp') }}" srcset="{{ asset('images/showcase/cnetpos-800.webp') }} 800w, {{ asset('images/showcase/cnetpos.webp') }} 1200w" sizes="(min-width: 992px) 600px, 92vw" alt="Website CNETPOS do chúng tôi thiết kế" width="1200" height="2250" loading="lazy" decoding="async">
                    </div>
                </article>
                <article class="pillar pillar--care">
                    <img class="pillar__photo" src="{{ asset('images/home/may-chu-dem.webp') }}" alt="" width="1200" height="800" loading="lazy" decoding="async">
                    <div class="pillar__copy">
                        <h3>Bảo trì website</h3>
                        <p>Web đang có mà không ai trông? Chúng tôi lo máy chủ, sao lưu, sửa lỗi và chỉnh nội dung hằng tháng.</p>
                        <a class="btn btn-outline-light" href="{{ route('services.detail', 'hosting-bao-tri-website') }}">Xem gói bảo trì</a>
                    </div>
                </article>
                <article class="pillar pillar--rent">
                    <div class="pillar__copy">
                        <h3>Thuê website, làm landing page</h3>
                        <p>Cần web sớm mà chưa muốn bỏ một khoản lớn thì trả theo tháng, đã gồm máy chủ và người trông web. Làm cả landing page để chạy quảng cáo.</p>
                        <a class="btn btn-dark" href="{{ $waasService->url }}">Xem cách thuê web</a>
                    </div>
                </article>
            </div>
        </div>
    </section>

    <x-ad-banners position="homepage_promo" class="container pt-5" />

    {{-- 4. Real projects only; the sample designs live in the theme block below. --}}
    @if ($projects->isNotEmpty())
        <section class="section section--night" id="du-an">
            <div class="container">
                <x-section-head title="Dự án thực tế đã triển khai" :href="route('projects.index')" link="Xem tất cả dự án" />
                <div class="works">
                    @foreach ($projects as $project)
                        <article class="work">
                            <a class="work__image" href="{{ $project->url }}" tabindex="-1" aria-hidden="true">
                                <x-img :src="$project->cover" :sizes="$loop->first ? '(min-width: 992px) 660px, 92vw' : '(min-width: 992px) 440px, 92vw'" alt="{{ $project->title }}" width="1440" height="900" loading="lazy" decoding="async" />
                            </a>
                            <h3><a href="{{ $project->url }}">{{ $project->title }}</a></h3>
                            @if ($project->excerpt)
                                <p>{{ \Illuminate\Support\Str::limit($project->excerpt, 95, preserveWords: true) }}</p>
                            @endif
                        </article>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- 5. Theme library by industry: themes that can be tried show their picture, the others are lines. --}}
    @if ($themeTabs->isNotEmpty())
        <section class="section" id="kho-giao-dien">
            <div class="container">
                <x-section-head title="Chọn mẫu theo ngành của anh chị" lead="Ưng mẫu nào thì làm theo mẫu đó, hoặc lấy làm gợi ý để thiết kế riêng." :href="route('themes.index')" link="Xem cả kho giao diện" />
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
                                                        <x-img :src="$theme->cover" sizes="(min-width: 992px) 600px, 92vw" alt="{{ $theme->name }}" width="800" height="500" loading="lazy" decoding="async" />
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
                                        <p>Thấy web nào ưng mắt, anh chị gửi cho chúng tôi. Chúng tôi làm theo kiểu đó, đúng ngành của mình.</p>
                                        <button class="btn btn-dark" type="button" data-bs-toggle="modal" data-bs-target="#consult-modal">Gửi web anh chị thích</button>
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
                <x-section-head title="Giá để anh chị tính trước" :href="route('pricing')" link="So sánh các gói" />
                @php($priceTabs = collect(['Bảo trì hằng tháng' => $carePlans, 'Làm và thuê website' => $websitePlans])->filter(fn ($plans) => $plans->isNotEmpty()))
                <div class="chip-list mb-4 nav" role="tablist">
                    @foreach ($priceTabs as $title => $plans)
                        <button @class(['chip', 'active' => $loop->first]) type="button" role="tab" id="price-tab-{{ $loop->index }}" data-bs-toggle="tab" data-bs-target="#price-panel-{{ $loop->index }}" aria-controls="price-panel-{{ $loop->index }}" aria-selected="{{ $loop->first ? 'true' : 'false' }}">{{ $title }}</button>
                    @endforeach
                </div>
                <div class="tab-content">
                    @foreach ($priceTabs as $title => $plans)
                        <div @class(['tab-pane', 'fade', 'show active' => $loop->first]) id="price-panel-{{ $loop->index }}" role="tabpanel" aria-labelledby="price-tab-{{ $loop->index }}" tabindex="0">
                            <div class="plans">
                                @foreach ($plans as $plan)
                                    <x-card.price :plan="$plan" />
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
                <p class="small text-muted mt-4 mb-0">Giá chưa bao gồm thuế VAT. Có ký hợp đồng và xuất hóa đơn VAT đầy đủ.</p>
            </div>
        </section>
    @endif

    {{-- Agencies: the services page has its own, longer band (partials/agency-band). --}}
    <section class="partner" id="agency">
        <div class="container partner__grid">
            <div>
                <h2>Anh chị là agency, studio? Phần web cứ để chúng tôi.</h2>
                <p>Chúng tôi làm website và phần mềm dưới tên thương hiệu của anh chị.</p>
                <div class="btn-row">
                    <a class="btn btn-dark" href="{{ route('agency') }}">Trao đổi hợp tác <x-icon name="arrow-right" /></a>
                    <button class="btn partner__ghost" type="button" data-bs-toggle="modal" data-bs-target="#consult-modal">Nhận hồ sơ năng lực</button>
                </div>
            </div>
            <ul class="partner__list">
                @foreach (['Bàn giao rõ ràng, đúng hẹn', 'Có người kỹ thuật hỗ trợ phía sau', 'Chi phí linh hoạt theo từng dự án', 'Đi cùng lâu dài, không chỉ một lần'] as $benefit)
                    <li>{{ $benefit }}</li>
                @endforeach
            </ul>
        </div>
    </section>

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
                <x-section-head title="Đọc trước khi làm web" :href="route('articles.index')" link="Xem tất cả bài viết" />
                <div class="reads">
                    <x-card.post :post="$posts->first()" variant="featured" />
                    <div class="reads__more">
                        @foreach ($posts->skip(1) as $post)
                            <x-card.post :post="$post" variant="row" />
                        @endforeach
                    </div>
                </div>
            </div>
        </section>
    @endif

    {{-- 7. Closing offer: the free website check --}}
    <section class="section section--night lead-section" id="soi-loi-web">
        <div class="container closing">
            <div>
                <h2>Web đang chậm hoặc ít ra đơn? Gửi chúng tôi xem giúp.</h2>
                <p class="closing__lead">Trong vòng 24 giờ, chúng tôi kiểm tra tốc độ, cách hiển thị trên điện thoại và trên Google, rồi gửi lại <strong>video phân tích 3 phút</strong> qua Zalo. Miễn phí, không ràng buộc.</p>
                <div class="closing__contacts">
                    <a href="tel:{{ site_config('phone_href') }}"><x-icon name="phone" /><span><small>Hotline</small><strong>{{ site_config('phone') }}</strong></span></a>
                    @if (site_config('zalo'))
                        <a href="{{ site_config('zalo') }}" target="_blank" rel="noopener"><x-icon name="brand-zalo" class="icon-zalo" /><span><small>Zalo</small><strong>Nhắn Zalo</strong></span></a>
                    @endif
                    <a href="mailto:{{ site_config('email') }}"><x-icon name="mail" /><span><small>Email</small><strong class="text-break">{{ site_config('email') }}</strong></span></a>
                </div>
            </div>
            <div class="closing__form">
                <x-audit-form id="audit-home" />
            </div>
        </div>
    </section>
@endsection
