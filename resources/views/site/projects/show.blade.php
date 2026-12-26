@extends('layouts.master')

@section('content')
    <section class="page-hero page-hero--project">
        <div class="container">
            <x-breadcrumbs :items="$breadcrumbs" />
            <div class="page-hero__grid">
                <div class="page-hero__copy">
                    <p class="eyebrow">{{ collect([$project->category_label, ...$project->industries->pluck('name'), $project->year])->filter()->implode(' · ') }}</p>
                    <h1>{{ $project->title }}</h1>
                    <p class="page-hero__lead">{{ $project->excerpt }}</p>
                    <dl class="fact-table">
                        @foreach (['Khách hàng' => $project->client, 'Loại dự án' => $project->category?->name, 'Thời gian' => $project->duration, 'Chi phí tham khảo' => $project->cost] as $label => $value)
                            @if ($value)
                                <div><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>
                            @endif
                        @endforeach
                    </dl>
                    <div class="btn-row">
                        <a class="btn btn-primary" href="#lam-du-an-tuong-tu">Làm dự án tương tự <x-icon name="arrow-right" /></a>
                        @if ($project->link)
                            <a class="btn btn-outline-light" href="{{ $project->link }}" target="_blank" rel="noopener">Xem website <x-icon name="external-link" /></a>
                        @endif
                    </div>
                </div>
                <x-gallery :slides="$project->slides" :title="$project->title" sizes="(min-width: 992px) 55vw, 100vw" />
            </div>
        </div>
    </section>

    @if ($project->challenge_html || $project->solution_html)
        <section class="section">
            <div class="container">
                @foreach (['Bài toán' => $project->challenge_html, 'Giải pháp' => $project->solution_html] as $title => $html)
                    @if ($html)
                        <article class="story side-by-side">
                            <h2 class="side-by-side__head">{{ $title }}</h2>
                            <div class="prose">{!! $html !!}</div>
                        </article>
                    @endif
                @endforeach
            </div>
        </section>
    @endif

    @if ($project->deliverables || $project->technologies->isNotEmpty())
        <section class="section section--soft">
            <div class="container">
                <div class="row gy-5 gx-lg-5">
                    @if ($project->deliverables)
                        <div class="col-lg-7">
                            <h2 class="mb-4">Hạng mục triển khai</h2>
                            <ul class="check-list check-list--2col">
                                @foreach ($project->deliverables as $item)
                                    <li>{{ $item }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                    @if ($project->technologies->isNotEmpty())
                        <div class="col-lg-5">
                            <h2>Công nghệ sử dụng</h2>
                            <ul class="tech-list">
                                @foreach ($project->technologies as $technology)
                                    <li>{{ $technology->logoHtml('1.5rem') }}<span>{{ $technology->name }}</span></li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                </div>
            </div>
        </section>
    @endif

    @if ($project->results)
        <section class="section">
            <div class="container">
                <x-section-head title="Kết quả" />
                <x-line-list grid icon="circle-check" :items="array_map(fn (string $result): array => [$result], $project->results)" />
            </div>
        </section>
    @endif

    @if ($relatedItems->isNotEmpty())
        <section class="section">
            <div class="container">
                <x-section-head title="Dự án khác" :href="route('projects.index')" link="Xem tất cả dự án" />
                <div class="project-grid">
                    @foreach ($relatedItems as $item)
                        <x-card.project :project="$item" />
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <x-lead-section id="lam-du-an-tuong-tu" title="Tư vấn dự án tương tự"
        :text="'Tham khảo dự án '.($project->code ?: $project->title).' và để lại nhu cầu. Chúng tôi điều chỉnh giao diện, tính năng cho phù hợp với doanh nghiệp của anh chị.'"
        :need="'Dự án tương tự: '.($project->code ?: $project->title)" />
@endsection
