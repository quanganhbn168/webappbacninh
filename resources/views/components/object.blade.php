{{-- An object on a transparent background: public/images/objects/{name}.webp and {name}-360.webp. --}}
@props(['name', 'alt' => ''])
@php($file = asset('images/objects/'.$name))
<img src="{{ $file }}-360.webp" srcset="{{ $file }}-360.webp 360w, {{ $file }}.webp 720w" sizes="(min-width: 992px) 336px, 144px" alt="{{ $alt }}" width="720" height="720" {{ $attributes->merge(['decoding' => 'async']) }}>
