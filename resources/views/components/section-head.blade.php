@props(['title', 'lead' => null, 'href' => null, 'link' => null, 'level' => 'h2'])
<div {{ $attributes->class(['section-head']) }}>
    <div>
        <{{ $level }} class="h2">{{ $title }}</{{ $level }}>
        @if ($lead)
            <p>{{ $lead }}</p>
        @endif
    </div>
    @if ($href)
        <a class="link-arrow" href="{{ $href }}">{{ $link ?? 'Xem tất cả' }} <x-icon name="arrow-right" /></a>
    @endif
</div>
