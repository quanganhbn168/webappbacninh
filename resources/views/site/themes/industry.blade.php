@extends('layouts.master')

@section('content')
    @php($faqs = $industry->faqItems())
    <x-hero eyebrow="Kho giao diện theo ngành" :title="$heading" :lead="$industry->description" class="page-hero--compact" object="con-lan"
        :image="$industry->bannerImage ? app(\App\Domain\Media\Actions\BuildResponsiveImage::class)->execute($industry->bannerImage, [480, 800, 1200]) : null" :imageAlt="$heading" />

    <section class="section" id="mau">
        <div class="container">
            <x-section-head :title="$themes->count().' giao diện cho ngành '.mb_strtolower($industry->name)" :href="route('themes.index')" link="Xem toàn bộ kho" />
            <div class="row g-4 row-cols-1 row-cols-md-2 row-cols-lg-3">
                @foreach ($themes as $theme)
                    <div class="col"><x-card.theme :theme="$theme" /></div>
                @endforeach
            </div>
        </div>
    </section>

    @if (filled($industry->content) || $faqs !== [])
        <section class="section section--soft">
            <div class="container">
                <div class="industry-column">
                    @if (filled($industry->content))
                        <div class="prose">{!! $industry->body_html !!}</div>
                    @endif
                    @if ($faqs !== [])
                        <section class="industry-faq" aria-labelledby="industry-faq-title">
                            <h2 id="industry-faq-title">Câu hỏi thường gặp</h2>
                            <x-faq :items="$faqs" :columns="1" name="industry-faq" />
                        </section>
                    @endif
                </div>
            </div>
        </section>
    @endif

    <x-project-showcase :projects="$projects" title="Dự án cùng ngành" />

    @if ($otherIndustries->isNotEmpty())
        <section class="section">
            <div class="container">
                <x-section-head title="Mẫu cho ngành khác" />
                <x-industry-links :industries="$otherIndustries" />
            </div>
        </section>
    @endif

    <x-lead-section id="tu-van-mau" :title="'Cần '.mb_strtolower($heading).'?'"
        text="Nói cho chúng tôi biết anh chị bán gì, khách là ai. Chúng tôi chọn mẫu gần nhất, chỉ ra phần cần đổi rồi báo giá."
        :need="$heading" />
@endsection
