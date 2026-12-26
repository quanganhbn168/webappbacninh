@props(['project', 'heading' => 'h3', 'sizes' => '(min-width: 992px) 33vw, (min-width: 768px) 50vw, 92vw', 'meta' => true, 'limit' => 120])
<article {{ $attributes->class(['work']) }}>
    <a class="work__image" href="{{ $project->url }}" tabindex="-1" aria-hidden="true">
        <x-img :src="$project->cover" :sizes="$sizes" alt="{{ $project->title }}" width="1440" height="900" loading="lazy" decoding="async" />
    </a>
    @if ($meta)
        <p class="work__meta"><span>{{ $project->category_label }}</span>@if (filled($project->cost))<span>{{ $project->cost }}</span>@endif</p>
    @endif
    <{{ $heading }}><a href="{{ $project->url }}">{{ $project->title }}</a></{{ $heading }}>
    @if ($project->excerpt)
        <p>{{ \Illuminate\Support\Str::limit($project->excerpt, $limit, preserveWords: true) }}</p>
    @endif
</article>
