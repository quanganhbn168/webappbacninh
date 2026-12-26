{{-- Sells our own landing pages, in the look of the main site. Texts: App\Domain\Landing\OfferDefaults. --}}
@extends('layouts.master')

@push('head')
    {{-- The campaign's own code; the layout already prints the site-wide one. Signed-in admins are left out. --}}
    @if (! auth('admin')->check())
        {!! $landing->head_code !!}
    @endif
@endpush

@php($phones = $themes->map(fn ($theme) => $theme->gallery_media->first(fn ($media) => $media->height > $media->width))->filter()->take(3)->values())

@section('content')
    <x-hero :eyebrow="$c['hero_eyebrow']" :title="$c['hero_title']" :highlight="$c['hero_highlight']" :lead="$c['hero_text']" :object="$phones->isEmpty() ? 'loa' : null">
        @if ($themes->isNotEmpty())
            <a class="btn btn-primary" href="#mau">Mở thử mẫu <x-icon name="arrow-right" /></a>
        @endif
        @if ($plans->isNotEmpty())
            <a class="btn btn-outline-light" href="#gia">Xem giá</a>
        @endif
        <x-slot:aside>
            @if ($phones->isNotEmpty())
                <div class="phones" aria-hidden="true">
                    @foreach ($phones as $phone)
                        <x-img :src="app(\App\Domain\Media\Actions\BuildResponsiveImage::class)->execute($phone, [240, 480])" sizes="208px" alt="" :width="$phone->width" :height="$phone->height" decoding="async" fetchpriority="{{ $loop->first ? 'high' : 'auto' }}" />
                    @endforeach
                </div>
            @endif
        </x-slot:aside>
    </x-hero>

    @if ($c['split_items'])
        <section class="section" id="chia-trang">
            <div class="container side-by-side">
                <div class="side-by-side__head">
                    <h2>{{ $c['split_title'] }}</h2>
                    @if ($c['split_text'])<p class="lead-text">{{ $c['split_text'] }}</p>@endif
                    <x-object name="manh-ghep" class="object pains__image" loading="lazy" />
                </div>
                <x-line-list :items="array_map(fn (array $item): array => [$item['title'], $item['text'] ?? null, ($item['icon'] ?? null) ?: 'check'], array_values($c['split_items']))" />
            </div>
        </section>
    @endif

    @if ($c['pains'])
        <section @class(['section', 'section--soft' => $c['split_items']]) id="mat-khach">
            <div class="container side-by-side">
                <div class="side-by-side__head">
                    <h2>{{ $c['pains_title'] }}</h2>
                    <x-object name="loa" class="object pains__image" loading="lazy" />
                </div>
                <ol class="pains__list">
                    @foreach ($c['pains'] as $pain)
                        <li class="pain">
                            <h3>{{ $pain['title'] }}</h3>
                            @if (filled($pain['text'] ?? null))<p>{{ $pain['text'] }}</p>@endif
                            @if (filled($pain['answer'] ?? null))<p class="pain__answer"><x-icon name="check" /> {{ $pain['answer'] }}</p>@endif
                        </li>
                    @endforeach
                </ol>
            </div>
        </section>
    @endif

    @if ($themes->isNotEmpty())
        <section class="section section--dark" id="mau">
            <div class="container">
                <x-section-head :title="$c['samples_title']" :lead="$c['samples_text']" />
                <ul class="samples">
                    @foreach ($themes as $theme)
                        <li>
                            <a class="sample" href="{{ $theme->demo_source }}" target="_blank" rel="noopener">
                                <span class="sample__image"><x-theme-picture :theme="$theme" sizes="(min-width: 992px) 400px, 92vw" /></span>
                                <h3>{{ $theme->name }}</h3>
                                <p>{{ $theme->description }}</p>
                                <span class="link-arrow">Mở trang mẫu <x-icon name="arrow-up-right" /></span>
                            </a>
                        </li>
                    @endforeach
                </ul>
                <p class="small mt-4 mb-0">Dự án, giá và số điện thoại trong trang mẫu chỉ để minh hoạ.</p>
            </div>
        </section>
    @endif

    @if ($plans->isNotEmpty())
        @php($more = $c['price_link_label'] && $c['price_link_url'])
        <section class="section section--soft" id="gia">
            @if ($plans->count() === 1)
                <div class="container side-by-side offer">
                    <div class="side-by-side__head">
                        <h2>{{ $c['price_title'] }}</h2>
                        <p class="lead-text">{{ $c['price_text'] }}</p>
                        @if ($more)<p><a class="link-arrow" href="{{ $c['price_link_url'] }}">{{ $c['price_link_label'] }} <x-icon name="arrow-right" /></a></p>@endif
                    </div>
                    <x-plans :plans="$plans" anchor="#dat-trang" />
                </div>
            @else
                <div class="container">
                    <x-section-head :title="$c['price_title']" :lead="$c['price_text']" :href="$more ? $c['price_link_url'] : null" :link="$c['price_link_label']" />
                    <x-plans :plans="$plans" anchor="#dat-trang" />
                </div>
            @endif
        </section>
    @endif

    @if ($c['steps'])
        <section class="section" id="cac-buoc">
            <div class="container">
                <x-section-head :title="$c['steps_title']" />
                <x-steps :items="array_map(fn (array $step): array => [$step['title'], $step['text'] ?? ''], array_values($c['steps']))" @class(['steps', 'steps--four' => count($c['steps']) === 4]) />
            </div>
        </section>
    @endif

    @if ($c['faqs'])
        <section class="section section--soft" id="cau-hoi">
            <div class="container">
                <x-section-head :title="$c['faq_title']" />
                <x-faq :items="array_map(fn (array $faq): array => [$faq['question'], $faq['answer']], array_values($c['faqs']))" />
            </div>
        </section>
    @endif

    <x-lead-section id="dat-trang" :title="$c['form_title']" :text="$c['form_text']" :need="$c['form_need']" />
@endsection
