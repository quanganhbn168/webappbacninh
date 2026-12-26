{{-- Real work on other pages; the heading only claims "this service" for projects marked as such. --}}
@props(['projects', 'linked' => false, 'title' => null])
@if ($projects->isNotEmpty())
    <section {{ $attributes->class(['section section--dark']) }} id="du-an">
        <div class="container">
            <x-section-head :title="$title ?? ($linked ? 'Dự án đã làm cho dịch vụ này' : 'Dự án chúng tôi đã triển khai')" :href="route('projects.index')" link="Xem tất cả dự án" />
            <div class="project-grid">
                @foreach ($projects as $project)
                    <x-card.project :project="$project" />
                @endforeach
            </div>
        </div>
    </section>
@endif
