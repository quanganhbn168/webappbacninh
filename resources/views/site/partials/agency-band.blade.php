{{-- Offer to agencies, shared by the home and services pages. --}}
<section class="gold-band" id="agency">
    <div class="container gold-band__grid">
        <div>
            <h2>Anh chị là agency, studio? Phần web cứ để chúng tôi.</h2>
            <p>Chúng tôi làm website và phần mềm dưới tên thương hiệu của anh chị.</p>
            <div class="btn-row">
                <a class="btn btn-dark" href="{{ route('agency') }}">Trao đổi hợp tác <x-icon name="arrow-right" /></a>
                <button class="btn btn-ghost" type="button" data-bs-toggle="modal" data-bs-target="#consult-modal">Nhận hồ sơ năng lực</button>
            </div>
        </div>
        <ul class="gold-band__list">
            @foreach (['Bàn giao rõ ràng, đúng hẹn', 'Có người kỹ thuật hỗ trợ phía sau', 'Chi phí linh hoạt theo từng dự án', 'Đi cùng lâu dài, không chỉ một lần'] as $benefit)
                <li>{{ $benefit }}</li>
            @endforeach
        </ul>
    </div>
</section>
