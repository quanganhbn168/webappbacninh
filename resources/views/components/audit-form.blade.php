{{-- The free website check form: address, phone / Zalo and the main need, nothing else. --}}
@props(['id' => 'audit', 'needs' => ['Bảo trì website', 'Làm mới website', 'Thuê website trọn gói (WaaS)']])
<form {{ $attributes->merge(['class' => 'lead-form']) }} action="{{ route('leads.store') }}" method="post" data-lead-form novalidate>
    @csrf
    <input type="hidden" name="kind" value="audit">
    <div style="position:absolute;left:-9999px" aria-hidden="true"><label>Website <input name="website" tabindex="-1" autocomplete="off"></label></div>
    <div class="row g-3">
        <div class="col-12">
            <label class="form-label" for="{{ $id }}-url">Đường dẫn website (nếu đã có)</label>
            <input class="form-control" id="{{ $id }}-url" name="audit_url" type="text" inputmode="url" autocomplete="url" maxlength="255" placeholder="tencongty.vn">
        </div>
        <div class="col-12">
            <label class="form-label" for="{{ $id }}-phone">Số điện thoại / Zalo nhận video <span class="text-danger">*</span></label>
            <input class="form-control" id="{{ $id }}-phone" name="phone" type="tel" inputmode="tel" autocomplete="tel" pattern="[0-9 +().-]{8,22}" maxlength="30" required placeholder="Số điện thoại">
        </div>
        <div class="col-12">
            <label class="form-label" for="{{ $id }}-need">Nhu cầu chính</label>
            <select class="form-select" id="{{ $id }}-need" name="need">
                @foreach ($needs as $need)
                    <option>{{ $need }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-12">
            <button class="btn btn-primary w-100" type="submit">Nhận video phân tích miễn phí <x-icon name="arrow-right" /></button>
        </div>
        <p class="small mb-0 opacity-75">Chúng tôi chỉ dùng số điện thoại để gửi video và tư vấn, theo <a href="{{ route('legal.privacy') }}">chính sách bảo mật</a>.</p>
    </div>
    <div class="alert mt-3 mb-0" data-lead-status role="status" hidden></div>
</form>
