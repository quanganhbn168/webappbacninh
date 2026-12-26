{{--
    The panel under a menu item: its links in columns named by their "column title". A mega item
    spans the header, any other gets a narrow panel under its word. On a phone both open in place.
--}}
<div @class(['dropdown-menu site-mega', 'site-mega--narrow' => ! $item['mega']])>
    <div class="container">
        <div class="site-mega__grid">
            @foreach (collect($item['children'])->groupBy('column') as $heading => $links)
                {{-- A column with descriptions lists its links one per row; a long one without spreads them side by side. --}}
                @php($described = $links->contains(fn (array $link): bool => filled($link['description'])))
                <div @class(['site-mega__column', 'site-mega__column--described' => $described, 'site-mega__column--wide' => ! $described && $links->count() > 6])>
                    @if ($heading !== '')<p class="site-mega__heading">{{ $heading }}</p>@endif
                    <ul class="site-mega__list">
                        @foreach ($links as $link)
                            <li>
                                <a class="site-mega__link" href="{{ $link['url'] }}" @if ($link['new_tab']) target="_blank" rel="noopener" @endif>
                                    <x-icon :name="$link['icon'] ?: 'chevron-right'" class="site-mega__icon" />
                                    <span>
                                        <span class="site-mega__title">{{ $link['title'] }}@if ($link['badge'])<em class="nav-badge">{{ $link['badge'] }}</em>@endif</span>
                                        @if ($link['description'])<small>{{ $link['description'] }}</small>@endif
                                    </span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
        </div>
        <div class="site-mega__foot">
            @if ($item['mega'])
                <p>Gọi <a href="tel:{{ site_config('phone_href') }}">{{ site_config('phone') }}</a> để được tư vấn miễn phí</p>
            @endif
            <a class="link-arrow" href="{{ $item['url'] }}" @if ($item['new_tab']) target="_blank" rel="noopener" @endif>Xem {{ \Illuminate\Support\Str::lcfirst($item['title']) }} <x-icon name="arrow-right" /></a>
        </div>
    </div>
</div>
