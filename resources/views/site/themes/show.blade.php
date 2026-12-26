@extends('layouts.master')

@section('content')
    @php
        // No picture of its own yet: the cover made of its name and trade stands in for the slider.
        $slides = $theme->image || $theme->gallery_media->isNotEmpty() ? $theme->slides : [];
        $tabs = array_filter([
            'giao-dien' => 'Giao diện',
            'tinh-nang' => $theme->included_features || $theme->customizations || $theme->audiences ? 'Tính năng' : null,
            'cac-trang' => $theme->pages ? 'Các trang' : null,
        ]);
    @endphp
    <section class="theme-detail">
        <div class="container">
            <x-breadcrumbs :items="$breadcrumbs" />
            <div class="row g-4 g-lg-5">
                <div class="col-lg-5 col-xl-4">
                    <aside class="theme-summary">
                        <p class="theme-summary__meta">
                            <span>{{ $theme->code }} · @if ($theme->category)<a href="{{ $theme->category->url }}">{{ $theme->industry_label }}</a>@else{{ $theme->industry_label }}@endif</span>
                            @if (filled($theme->badge))<span class="tag tag--gold">{{ $theme->badge }}</span>@endif
                        </p>
                        <h1>{{ $theme->name }}</h1>
                        <p class="theme-summary__lead">{{ $theme->description }}</p>
                        <dl class="theme-summary__specs">
                            <div><dt>Loại website</dt><dd>{{ $theme->type_label }}</dd></div>
                            @if ($theme->pages)<div><dt>Số trang</dt><dd>{{ count($theme->pages) }}</dd></div>@endif
                            <div><dt>Hiển thị</dt><dd>Điện thoại, máy tính bảng, máy tính</dd></div>
                            <div><dt>Thời gian dự kiến</dt><dd>{{ $theme->duration ?: 'Theo phạm vi' }}</dd></div>
                        </dl>
                        <x-theme-price :theme="$theme" label="Giá tham khảo từ" class="theme-summary__price" />
                        <p class="small text-muted">Giá chính thức tùy nội dung, chức năng và phần cần đổi.</p>
                        <div class="theme-summary__actions">
                            <a class="btn btn-primary" href="#chon-mau">Chọn mẫu này <x-icon name="arrow-right" /></a>
                            @if ($theme->preview_url)
                                <a class="btn btn-outline-dark" href="{{ $theme->preview_url }}" target="_blank" rel="noopener">Xem demo <x-icon name="external-link" /></a>
                            @endif
                        </div>
                        <a class="link-arrow" href="tel:{{ site_config('phone_href') }}"><x-icon name="phone" /> {{ site_config('phone') }}</a>
                        @if ($previousTheme || $nextTheme)
                            <nav class="theme-summary__pager" aria-label="Mẫu trước và mẫu tiếp theo">
                                @if ($previousTheme)<a href="{{ $previousTheme->url }}" rel="prev"><small><x-icon name="arrow-left" /> Mẫu trước</small>{{ $previousTheme->name }}</a>@endif
                                @if ($nextTheme)<a class="theme-summary__next" href="{{ $nextTheme->url }}" rel="next"><small>Mẫu tiếp theo <x-icon name="arrow-right" /></small>{{ $nextTheme->name }}</a>@endif
                            </nav>
                        @endif
                    </aside>
                </div>
                <div class="col-lg-7 col-xl-8">
                    <ul class="nav theme-tabs" role="tablist">
                        @foreach ($tabs as $key => $label)
                            <li role="presentation">
                                <button @class(['theme-tabs__button', 'active' => $loop->first]) id="tab-{{ $key }}" type="button" role="tab" data-bs-toggle="tab" data-bs-target="#{{ $key }}" aria-controls="{{ $key }}" aria-selected="{{ $loop->first ? 'true' : 'false' }}">
                                    {{ $label }}
                                    @if ($key === 'giao-dien' && count($slides) > 1)<span>{{ count($slides) }}</span>@endif
                                </button>
                            </li>
                        @endforeach
                    </ul>
                    <div class="tab-content">
                        <div class="tab-pane fade show active" id="giao-dien" role="tabpanel" aria-labelledby="tab-giao-dien" tabindex="0">
                            @if ($slides)
                                <x-gallery :slides="$slides" :title="$theme->name" sizes="(min-width: 992px) 60vw, 100vw" width="960" height="600" scroll />
                            @else
                                <x-theme-picture :theme="$theme" large />
                                <p class="small text-muted mt-3 mb-0">Mẫu này chưa có ảnh chụp trang thật. Để lại số điện thoại để được tư vấn bố cục theo ngành.</p>
                            @endif
                        </div>
                        @isset($tabs['tinh-nang'])
                            <div class="tab-pane fade" id="tinh-nang" role="tabpanel" aria-labelledby="tab-tinh-nang" tabindex="0">
                                @foreach ([
                                    'Có sẵn trong mẫu' => $theme->included_features,
                                    'Đổi được theo doanh nghiệp' => $theme->customizations,
                                    'Mẫu này phù hợp với ai?' => $theme->audiences,
                                ] as $heading => $items)
                                    @if ($items)
                                        <div class="theme-list">
                                            <h2>{{ $heading }}</h2>
                                            <ul class="check-list check-list--2col">@foreach ($items as $item)<li>{{ $item }}</li>@endforeach</ul>
                                        </div>
                                    @endif
                                @endforeach
                            </div>
                        @endisset
                        @isset($tabs['cac-trang'])
                            <div class="tab-pane fade" id="cac-trang" role="tabpanel" aria-labelledby="tab-cac-trang" tabindex="0">
                                <div class="theme-list">
                                    <h2>Các trang dự kiến</h2>
                                    <ul class="chip-list">@foreach ($theme->pages as $page)<li class="chip">{{ $page }}</li>@endforeach</ul>
                                </div>
                            </div>
                        @endisset
                    </div>
                    <div class="theme-cta">
                        <div>
                            <h2>Cần tính năng theo yêu cầu?</h2>
                            <p>Mẫu giao diện có thể mở rộng thêm tính năng theo nghiệp vụ của doanh nghiệp.</p>
                        </div>
                        <button class="btn btn-dark" type="button" data-bs-toggle="modal" data-bs-target="#consult-modal">Hỏi thêm <x-icon name="arrow-right" /></button>
                    </div>
                </div>
            </div>
        </div>
    </section>

    @if ($relatedThemes->isNotEmpty())
        <section class="section section--soft">
            <div class="container">
                <x-section-head title="Mẫu tương tự" :href="route('themes.index')" link="Xem tất cả mẫu" />
                <div class="row g-4 row-cols-1 row-cols-md-2 row-cols-lg-3">
                    @foreach ($relatedThemes as $related)
                        <div class="col"><x-card.theme :theme="$related" /></div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    @if ($careServices->isNotEmpty())
        <section class="section section--dark">
            <div class="container side-by-side">
                <div class="side-by-side__head">
                    <h2>Dịch vụ chăm sóc website</h2>
                    <p class="lead-text">Đăng ký riêng từng dịch vụ sau khi website đi vào hoạt động.</p>
                </div>
                <ul class="price-lines">
                    @foreach ($careServices as $service)
                        <li><x-price-line :href="$service->url" :icon="$service->icon_class" :title="$service->card_title ?: $service->need_label" :text="$service->title" /></li>
                    @endforeach
                </ul>
            </div>
        </section>
    @endif

    <x-lead-section id="chon-mau" :title="'Đăng ký tư vấn mẫu '.$theme->code"
        text="Để lại số điện thoại, chúng tôi tư vấn miễn phí phần tùy chỉnh, tính năng bổ sung và gửi báo giá chi tiết."
        :need="'Mẫu giao diện '.$theme->code" />
@endsection
