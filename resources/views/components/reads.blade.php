{{-- Posts: the first one large, the others beside it. --}}
@props(['posts'])
<div {{ $attributes->class(['reads']) }}>
    <x-card.post :post="$posts->first()" variant="featured" />
    @if ($posts->count() > 1)
        <div>
            @foreach ($posts->skip(1) as $post)
                <x-card.post :post="$post" variant="row" />
            @endforeach
        </div>
    @endif
</div>
