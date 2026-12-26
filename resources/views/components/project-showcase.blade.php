{{-- Real work on other pages; on a service page Service::showcase() gives the title that fits the projects. --}}
@props(['projects', 'title' => 'Dự án chúng tôi đã triển khai'])
@if ($projects->isNotEmpty())
    <section {{ $attributes->class(['section section--dark']) }} id="du-an">
        <div class="container">
            <x-section-head :title="$title" :href="route('projects.index')" link="Xem tất cả dự án" />
            <div class="project-grid">
                @foreach ($projects as $project)
                    <x-card.project :project="$project" />
                @endforeach
            </div>
        </div>
    </section>
@endif
