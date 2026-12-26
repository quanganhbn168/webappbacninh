@extends('layouts.master')

@section('content')
    <x-hero object="con-lan" class="page-hero--compact" />

    <div data-theme-library>
        <section class="section theme-library" id="kho">
            <div class="container">
                <h2 class="visually-hidden">Danh sách mẫu website</h2>
                <form class="theme-toolbar" data-theme-filters aria-label="Lọc giao diện">
                    <div class="search-field theme-toolbar__search">
                        <x-icon name="search" />
                        <input class="form-control" name="search" type="search" placeholder="Tên mẫu, ngành nghề…" aria-label="Tìm giao diện">
                    </div>
                    <div class="dropdown">
                        <button class="btn theme-toolbar__button dropdown-toggle" type="button" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false">Loại website</button>
                        <div class="dropdown-menu theme-toolbar__menu">
                            @foreach (\App\Enums\TemplateType::cases() as $type)
                                <div class="form-check"><input class="form-check-input" type="checkbox" name="type" value="{{ $type->value }}" id="type-{{ $type->value }}"><label class="form-check-label" for="type-{{ $type->value }}">{{ $type->label() }}</label></div>
                            @endforeach
                        </div>
                    </div>
                    <select class="form-select theme-toolbar__select" name="industry" aria-label="Ngành nghề">
                        <option value="all">Tất cả ngành nghề</option>
                        @foreach ($industries as $industry)
                            <option value="{{ $industry->slug }}">{{ $industry->name }}</option>
                        @endforeach
                    </select>
                    <div class="dropdown">
                        <button class="btn theme-toolbar__button dropdown-toggle" type="button" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false">Mức giá</button>
                        <div class="dropdown-menu theme-toolbar__menu">
                            @foreach (['all' => 'Tất cả', 'under10' => 'Dưới 10 triệu', '10to20' => '10 - 20 triệu', 'over20' => 'Trên 20 triệu'] as $value => $label)
                                <div class="form-check"><input class="form-check-input" type="radio" name="price" value="{{ $value }}" id="price-{{ $value }}" @checked($value === 'all')><label class="form-check-label" for="price-{{ $value }}">{{ $label }}</label></div>
                            @endforeach
                        </div>
                    </div>
                    @if ($features->isNotEmpty())
                        <div class="dropdown">
                            <button class="btn theme-toolbar__button dropdown-toggle" type="button" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false">Tính năng</button>
                            <div class="dropdown-menu theme-toolbar__menu">
                                @foreach ($features as $feature)
                                    <div class="form-check"><input class="form-check-input" type="checkbox" name="feature" value="{{ $feature->slug }}" id="feature-{{ $feature->slug }}"><label class="form-check-label" for="feature-{{ $feature->slug }}">{{ $feature->name }}</label></div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </form>
                <div class="theme-resultbar">
                    <p class="mb-0"><strong data-theme-count>{{ $themes->count() }}</strong> giao diện</p>
                    <div class="d-flex flex-wrap align-items-center gap-2" data-theme-chips hidden></div>
                    <label class="d-flex align-items-center gap-2 ms-auto"><span class="small text-muted text-nowrap">Sắp xếp</span>
                        <select class="form-select form-select-sm" data-theme-sort>
                            <option value="featured">Nổi bật</option>
                            <option value="newest">Mới nhất</option>
                            <option value="price-asc">Giá thấp đến cao</option>
                            <option value="price-desc">Giá cao đến thấp</option>
                            <option value="name-asc">Tên A - Z</option>
                        </select>
                    </label>
                </div>
                <div class="row g-4 row-cols-1 row-cols-md-2 row-cols-lg-3" data-theme-list aria-live="polite">
                    @foreach ($themes as $theme)
                        <div class="col" data-theme-card-wrapper><x-card.theme :theme="$theme" :first="$loop->first" /></div>
                    @endforeach
                </div>
                <div class="empty-state" data-theme-empty hidden>
                    <h3>Chưa có mẫu phù hợp</h3>
                    <p>Vui lòng bỏ bớt bộ lọc hoặc liên hệ để được tư vấn mẫu phù hợp.</p>
                    <button class="btn btn-primary" type="button" data-theme-reset>Đặt lại bộ lọc</button>
                </div>
                <nav class="mt-4" aria-label="Phân trang kho giao diện"><ul class="pagination justify-content-center flex-wrap gap-1" data-theme-pager></ul></nav>
            </div>
        </section>
    </div>

    @if ($industries->isNotEmpty())
        <section class="section section--soft">
            <div class="container">
                <x-section-head title="Giao diện theo ngành" />
                <x-industry-links :industries="$industries" />
            </div>
        </section>
    @endif

    <section class="section">
        <div class="container">
            <x-section-head title="Tùy chỉnh theo thương hiệu" lead="Bắt đầu từ mẫu có sẵn để rút ngắn thời gian, hoàn thiện theo nhận diện riêng của doanh nghiệp." />
            <div class="row g-4 row-cols-1 row-cols-md-3">
                @foreach ([
                    ['palette', 'Nhận diện thương hiệu', 'Áp dụng logo, màu sắc và hình ảnh thực tế của doanh nghiệp.'],
                    ['layers', 'Bố cục và nội dung', 'Thêm, bớt, sắp xếp các phần theo sản phẩm và dịch vụ.'],
                    ['puzzle', 'Mở rộng tính năng', 'Đặt lịch, báo giá, bán hàng, tích hợp phần mềm đang sử dụng.'],
                ] as [$icon, $title, $text])
                    <div class="col"><x-feature-card :icon="$icon" :title="$title" :text="$text" /></div>
                @endforeach
            </div>
        </div>
    </section>

    <x-lead-section id="tu-van-mau" title="Tư vấn chọn mẫu giao diện"
        text="Gửi mã mẫu hoặc website tham khảo, chúng tôi tư vấn miễn phí phương án phù hợp và báo giá phần tùy chỉnh."
        need="Tư vấn mẫu giao diện" />
@endsection
