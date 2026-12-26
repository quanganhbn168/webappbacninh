{{-- Policy / terms page: hero, table of contents and numbered sections. --}}
@props(['title' => null, 'eyebrow' => null, 'summary' => null, 'notice' => null, 'object' => 'khien', 'updated' => null, 'sections' => []])
<x-hero :eyebrow="$eyebrow" :title="$title" :lead="$summary" :object="$object" class="page-hero--compact">
    @if ($updated)
        <x-slot:meta>
            <div class="page-hero__meta">
                <span><x-icon name="calendar-check" class="icon-sm" /> Cập nhật lần cuối: {{ \Illuminate\Support\Carbon::parse($updated)->format('d/m/Y') }}</span>
            </div>
        </x-slot:meta>
    @endif
</x-hero>

<section class="section">
    <div class="container">
        <div class="row g-4 g-lg-5 align-items-start">
            <aside class="col-lg-4 col-xl-3">
                <nav class="legal-toc" aria-label="Nội dung chính">
                    <strong>Nội dung chính</strong>
                    @foreach ($sections as $section)
                        <a href="#muc-{{ $loop->iteration }}">{{ $section['heading'] }}</a>
                    @endforeach
                </nav>
            </aside>
            <div class="col-lg-8 col-xl-9">
                @if ($notice)
                    <div class="legal-notice"><x-icon name="info" /><p>{{ $notice }}</p></div>
                @endif
                <div class="legal-document prose">
                    @foreach ($sections as $section)
                        <article id="muc-{{ $loop->iteration }}">
                            <h2>{{ $section['heading'] }}</h2>
                            @if (filled($section['content'] ?? null))
                                <p>{{ $section['content'] }}</p>
                            @endif
                            @if (! empty($section['items']))
                                <ul>
                                    @foreach ($section['items'] as $item)
                                        <li>{{ $item }}</li>
                                    @endforeach
                                </ul>
                            @endif
                        </article>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</section>

<x-cta-banner title="Có điểm nào chưa rõ, anh chị cứ hỏi." text="Gọi, nhắn Zalo hoặc để lại số, chúng tôi giải thích từng mục." button="Hỏi chúng tôi" :secondary-href="route('contact')" secondary-label="Trang liên hệ" />
