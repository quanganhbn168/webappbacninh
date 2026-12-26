{{-- Price tables to open, one line each: what it is for, and where its prices start. --}}
@props(['groups'])
<ul {{ $attributes->class(['price-lines']) }}>
    @foreach ($groups as $group)
        <li><x-price-line :href="$group->url" :icon="$group->icon ?: 'layers'" :title="$group->name" :text="$group->summary" :price="$group->startingPrice()" /></li>
    @endforeach
</ul>
