{{--
    Websites we built, scrolling by themselves inside a browser and a phone (js/site/showcase.js).
    Pictures live in public/images/showcase: {key}.webp, {key}-800.webp and {key}-phone.webp, and for
    the first site also its first screen: {key}-top.webp, {key}-top-640.webp and {key}-top-phone.webp.
    Only those first screens are downloaded with the page; the script asks for the long pictures later.
--}}
@props(['sites' => \App\Domain\Site\Showcase::SITES])
@php($top = asset('images/showcase/'.$sites[0]['key'].'-top'))
<div {{ $attributes->class('showcase') }} data-showcase role="group" aria-label="Website chúng tôi đã làm">
    <div class="showcase__stage">
        <div class="showcase__browser">
            <div class="showcase__bar" aria-hidden="true"><i></i><i></i><i></i><span data-showcase-address>{{ $sites[0]['address'] }}</span></div>
            <div class="showcase__screen">
                <img class="showcase__opening" data-showcase-opening src="{{ $top }}-640.webp" srcset="{{ $top }}-640.webp 640w, {{ $top }}.webp 1200w"
                    sizes="(min-width: 1200px) 560px, (min-width: 992px) 46vw, 88vw" fetchpriority="high"
                    alt="Website {{ $sites[0]['name'] }} trên máy tính" width="1200" height="750" decoding="sync">
                @foreach ($sites as $site)
                    @php($file = asset('images/showcase/'.$site['key']))
                    <img data-showcase-page="{{ $loop->index }}" data-srcset="{{ $file }}-800.webp 800w, {{ $file }}.webp 1200w"
                        sizes="(min-width: 1200px) 560px, (min-width: 992px) 46vw, 88vw"
                        alt="Website {{ $site['name'] }} trên máy tính" width="1200" height="2250" decoding="async">
                @endforeach
            </div>
        </div>
        <div class="showcase__phone">
            <div class="showcase__screen">
                <img class="showcase__opening" data-showcase-opening src="{{ $top }}-phone.webp"
                    alt="Website {{ $sites[0]['name'] }} trên điện thoại" width="300" height="600" decoding="sync">
                @foreach ($sites as $site)
                    <img data-showcase-page="{{ $loop->index }}" data-src="{{ asset('images/showcase/'.$site['key'].'-phone.webp') }}"
                        alt="Website {{ $site['name'] }} trên điện thoại" width="400" height="1600" decoding="async">
                @endforeach
            </div>
        </div>
    </div>
    <div class="showcase__controls">
        @foreach ($sites as $site)
            <button type="button" data-showcase-pick="{{ $loop->index }}" data-address="{{ $site['address'] }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}">{{ $site['name'] }}</button>
        @endforeach
        <button type="button" class="showcase__pause" data-showcase-pause aria-pressed="false" aria-label="Dừng chuyển động">
            <x-icon name="pause" /><x-icon name="play" />
        </button>
    </div>
</div>
