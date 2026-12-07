{{-- Steps as [title, text], one under the other. --}}
@props(['items'])
<ol {{ $attributes->class(['timeline']) }}>
    @foreach ($items as [$title, $text])
        <li>
            <h3>{{ $title }}</h3>
            @if ($text)
                <p>{{ $text }}</p>
            @endif
        </li>
    @endforeach
</ol>
