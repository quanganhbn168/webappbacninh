{{-- Closing block with the contact form. --}}
@props(['title' => 'Nhận tư vấn', 'text' => 'Gửi thông tin để được tư vấn.', 'need' => '', 'eyebrow' => null])
<section {{ $attributes->merge(['class' => 'section section--dark lead-section']) }}>
    <div class="container closing">
        <div>
            @if ($eyebrow)
                <p class="eyebrow">{{ $eyebrow }}</p>
            @endif
            <h2>{{ $title }}</h2>
            <p class="closing__lead">{{ $text }}</p>
            <x-contacts />
        </div>
        <div class="closing__form">
            <x-lead-form :need="$need" :id="$attributes->get('id', 'lead').'-form'" />
        </div>
    </div>
</section>
