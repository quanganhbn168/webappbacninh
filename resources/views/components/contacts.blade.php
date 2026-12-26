{{-- Hotline, Zalo and email from admin → Cài đặt, for a night background. --}}
<div {{ $attributes->class('closing__contacts') }}>
    <a href="tel:{{ site_config('phone_href') }}"><x-icon name="phone" /><span><small>Hotline</small><strong>{{ site_config('phone') }}</strong></span></a>
    @if (site_config('zalo'))
        <a href="{{ site_config('zalo') }}" target="_blank" rel="noopener"><x-icon name="brand-zalo" class="icon-zalo" /><span><small>Zalo</small><strong>Nhắn Zalo</strong></span></a>
    @endif
    <a href="mailto:{{ site_config('email') }}"><x-icon name="mail" /><span><small>Email</small><strong class="text-break">{{ site_config('email') }}</strong></span></a>
</div>
