{{-- The menu itself is edited in the admin (Menu → Menu chính). Below xl it is a full panel from the right. --}}
@php($menu = app(\App\Domain\Navigation\Actions\BuildMenuTree::class)->execute(\App\Models\Menu::HEADER))
<header class="site-header">
    <nav class="navbar navbar-expand-xl p-0" aria-label="Điều hướng chính">
        <div class="container site-header__inner">
            @include('site.partials.brand')

            <div class="offcanvas offcanvas-end site-nav" tabindex="-1" id="site-nav" aria-labelledby="site-nav-title">
                <div class="offcanvas-header">
                    <span class="offcanvas-title" id="site-nav-title">Menu</span>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" data-bs-target="#site-nav" aria-label="Đóng menu"></button>
                </div>
                <div class="offcanvas-body">
                    <ul class="navbar-nav site-nav__list">
                        @php($activeIndex = \App\Domain\Navigation\Actions\BuildMenuTree::activeIndex($menu))
                        @foreach ($menu as $item)
                            @php($active = $loop->index === $activeIndex)
                            @php($hasPanel = $item['children'] !== [])
                            <li @class(['nav-item', 'dropdown site-nav__dropdown' => $hasPanel, 'site-nav__dropdown--mega' => $hasPanel && $item['mega']])>
                                <a @class(['nav-link', 'active' => $active]) href="{{ $item['url'] }}" @if ($active) aria-current="{{ $item['url'] === '/'.request()->path() ? 'page' : 'true' }}" @endif @if ($item['new_tab']) target="_blank" rel="noopener" @endif><span class="site-nav__text">{{ $item['title'] }}</span>@if ($item['badge'])<em class="nav-badge">{{ $item['badge'] }}</em>@endif</a>
                                @if ($hasPanel)
                                    <button class="dropdown-toggle site-nav__toggle" type="button" data-bs-toggle="dropdown" data-bs-display="static" aria-expanded="false" aria-label="Mở danh sách {{ mb_strtolower($item['title']) }}"><x-icon name="chevron-down" class="site-nav__caret" /></button>
                                    @include('site.partials.mega-menu', ['item' => $item])
                                @endif
                            </li>
                        @endforeach
                    </ul>
                    <div class="site-nav__actions d-xl-none">
                        <a class="btn btn-primary" href="{{ route('home') }}#soi-loi-web">Kiểm tra web miễn phí</a>
                        <x-contacts class="site-nav__contacts" />
                    </div>
                </div>
            </div>

            <div class="site-header__actions">
                <a class="site-header__call d-none d-xxl-inline-flex" href="tel:{{ site_config('phone_href') }}"><x-icon name="phone" />{{ site_config('phone') }}</a>
                <a class="btn btn-primary d-none d-sm-inline-flex" href="{{ route('home') }}#soi-loi-web">Kiểm tra web miễn phí</a>
                <button class="btn btn-icon site-header__open d-xl-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#site-nav" aria-controls="site-nav" aria-label="Mở menu">
                    <x-icon name="menu" />
                </button>
            </div>
        </div>
    </nav>
</header>
