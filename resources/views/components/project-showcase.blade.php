{{-- Real work on a service page; the heading only claims "this service" for projects marked as such. --}}
@props(['projects', 'linked' => false])
@if ($projects->isNotEmpty())
    <section {{ $attributes->class(['section']) }} id="du-an">
        <div class="container">
            <x-section-head eyebrow="Dự án" :title="$linked ? 'Dự án đã làm cho dịch vụ này' : 'Dự án chúng tôi đã triển khai'" :href="route('projects.index')" link="Xem toàn bộ dự án" />
            <div class="row g-4 row-cols-1 row-cols-md-2 row-cols-lg-3">
                @foreach ($projects as $project)
                    <div class="col"><x-card.project :project="$project" /></div>
                @endforeach
            </div>
        </div>
    </section>
@endif
