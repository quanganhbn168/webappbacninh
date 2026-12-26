{{-- Plans side by side in one table; "anchor" is the form their buttons go to (default: the consult dialog).
    "details" adds a link to the plan on the page of its service, for places that are not that page. --}}
@props(['plans', 'anchor' => null, 'details' => false])
<div {{ $attributes->class(['plans']) }}>
    @foreach ($plans as $plan)
        <x-card.price :plan="$plan" :anchor="$anchor" :details="$details" />
    @endforeach
</div>
