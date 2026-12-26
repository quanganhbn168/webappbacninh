{{-- Lines of [title, text, icon]; the text and the icon may be missing. "grid" puts them in two columns. --}}
@props(['items', 'grid' => false, 'icon' => null])
<ul {{ $attributes->class(['line-list', 'line-list--grid' => $grid]) }}>
    @foreach ($items as $item)
        <li>
            @if ($name = $item[2] ?? $icon)
                <x-icon :name="$name" />
            @endif
            <div>
                <h3>{{ $item[0] }}</h3>
                @if (filled($item[1] ?? null))
                    <p>{{ $item[1] }}</p>
                @endif
            </div>
        </li>
    @endforeach
</ul>
