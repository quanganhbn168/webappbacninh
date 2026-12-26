{{-- For a website: hosting, domain, email… For any other service: the ones of the same category. --}}
@if ($related->isNotEmpty())
    <section class="section section--soft" id="dich-vu-lien-quan">
        <div class="container side-by-side">
            <div class="side-by-side__head">
                <h2>Dịch vụ liên quan</h2>
                <p class="lead-text">Đăng ký thêm theo nhu cầu, không bắt buộc.</p>
            </div>
            <ul class="price-lines">
                @foreach ($related as $other)
                    <li><x-price-line :href="$other->url" :icon="$other->icon_class" :title="$other->name" :text="$other->card_line" :price="$other->price_label" /></li>
                @endforeach
            </ul>
        </div>
    </section>
@endif
