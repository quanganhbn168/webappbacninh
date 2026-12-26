{{--
    The picture of a design: its own screenshot, or a cover made of its name and trade while the
    admin has not uploaded one. Fills the frame around it; "large" brings its own frame.
--}}
@props(['theme', 'sizes' => '100vw', 'large' => false, 'first' => false])
@if ($theme->image)
    <x-img :src="$theme->cover" :sizes="$sizes" alt="{{ $theme->name }}" width="800" height="500" loading="{{ $first ? 'eager' : 'lazy' }}" fetchpriority="{{ $first ? 'high' : 'auto' }}" decoding="async" />
@else
    <span @class(['theme-cover', 'theme-cover--large' => $large])>
        <span class="theme-cover__bar" aria-hidden="true"><i></i><i></i><i></i></span>
        <span class="theme-cover__body">
            <x-icon :name="$theme->type?->icon() ?? 'app-window'" />
            <b>{{ $theme->industry_label }}</b>
            {{ $theme->type_label }}
        </span>
    </span>
@endif
