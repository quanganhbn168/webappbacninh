{{-- Plans side by side in one table; "anchor" is the form their buttons go to (default: the consult dialog). --}}
@props(['plans', 'anchor' => null])
<div {{ $attributes->class(['plans']) }}>
    @foreach ($plans as $plan)
        <x-card.price :plan="$plan" :anchor="$anchor" />
    @endforeach
</div>
