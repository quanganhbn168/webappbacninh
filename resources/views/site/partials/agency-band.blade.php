{{-- Offer to agencies, shared by the home and services pages. --}}
<section class="gold-band" id="agency">
    <div class="container gold-band__grid">
        <div>
            <h2>Đối tác kỹ thuật cho agency và studio</h2>
            <p>Triển khai website và phần mềm dưới thương hiệu của đối tác (white-label).</p>
            <div class="btn-row">
                <a class="btn btn-dark" href="{{ route('agency') }}">Trao đổi hợp tác <x-icon name="arrow-right" /></a>
                <button class="btn btn-ghost" type="button" data-bs-toggle="modal" data-bs-target="#consult-modal">Nhận hồ sơ năng lực</button>
            </div>
        </div>
        <ul class="gold-band__list">
            @foreach (['Bàn giao đúng tiến độ', 'Đội ngũ kỹ thuật hỗ trợ sau bàn giao', 'Chi phí linh hoạt theo từng dự án', 'Đồng hành lâu dài cùng đối tác'] as $benefit)
                <li>{{ $benefit }}</li>
            @endforeach
        </ul>
    </div>
</section>
