{{--
    Service cards, shared by the home and services pages: the services switched on
    in the admin, between the fixed pages that are not services themselves.
--}}
@php
    $cards = $gridServices->map(fn (\App\Models\Service $service): array => [$service->icon_class, $service->grid_title, $service->grid_text, $service->url])
        ->push(['server', 'Hosting / Domain / Email', 'Hạ tầng ổn định, bảo mật cao', route('hosting')]);
@endphp
<div class="row g-3 g-lg-4 row-cols-1 row-cols-sm-2 row-cols-lg-4 justify-content-center">
    @foreach ($cards as [$icon, $title, $text, $href])
        <div class="col"><x-feature-card :icon="$icon" :title="$title" :text="$text" :href="$href" class="feature-card--row" /></div>
    @endforeach
</div>
