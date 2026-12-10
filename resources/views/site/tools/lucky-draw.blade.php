@extends('layouts.tool')

@section('tool-content')
<div class="container py-5" data-lucky-draw>
    <div class="text-center mb-4">
        <h1 class="display-5 fw-bold mb-2">Quay số trúng thưởng</h1>
        <p class="lead text-muted mb-0">Bốc thăm may mắn cho tiệc tất niên, hội nghị, khai trương.</p>
    </div>

    <div class="row g-4">
        <div class="col-lg-5">
            <div class="tool-info">
                <div class="mb-3">
                    <label class="form-label fw-bold" for="draw-title">Tên chương trình</label>
                    <input type="text" class="form-control" id="draw-title" data-field="title" maxlength="120" value="Quay số may mắn">
                </div>

                <div class="mb-3">
                    <label class="form-label fw-bold" for="draw-logo">Logo</label>
                    <div class="input-group">
                        <input type="file" class="form-control" id="draw-logo" data-field="logo" accept="image/png,image/jpeg,image/webp,image/svg+xml">
                        <button type="button" class="btn btn-outline-secondary" data-action="remove-logo" aria-label="Bỏ logo"><x-icon name="x" /></button>
                    </div>
                </div>

                <div class="mb-3">
                    <div class="d-flex justify-content-between align-items-end mb-2">
                        <label class="form-label fw-bold mb-0" for="draw-people">Người tham dự</label>
                        <span class="badge text-bg-light" data-people-count>0 người</span>
                    </div>
                    <textarea class="form-control lucky-draw-people" id="draw-people" data-field="people" rows="8" spellcheck="false" placeholder="Mã&#9;Họ tên&#9;Đơn vị"></textarea>
                </div>

                <div class="mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="form-label fw-bold mb-0">Giải thưởng</span>
                        <button type="button" class="btn btn-sm btn-outline-secondary" data-action="add-prize"><x-icon name="plus" class="me-1" />Thêm giải</button>
                    </div>
                    <div class="vstack gap-2" data-prizes></div>
                </div>

                <div class="d-flex flex-wrap gap-2">
                    <button type="button" class="btn btn-outline-secondary" data-action="copy"><x-icon name="copy" class="me-1" />Sao chép kết quả</button>
                    <button type="button" class="btn btn-outline-secondary" data-action="export"><x-icon name="download" class="me-1" />Tải kết quả</button>
                    <button type="button" class="btn btn-outline-danger" data-action="reset"><x-icon name="rotate-ccw" class="me-1" /><span>Quay lại từ đầu</span></button>
                </div>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="lucky-draw-stage" data-stage>
                <canvas class="lucky-draw-confetti" data-confetti aria-hidden="true"></canvas>
                <button type="button" class="btn btn-sm lucky-draw-fullscreen" data-action="fullscreen" aria-label="Toàn màn hình">
                    <span data-when="normal"><x-icon name="maximize" /></span><span data-when="fullscreen"><x-icon name="minimize" /></span>
                </button>

                <div class="lucky-draw-brand">
                    <img src="" alt="" class="lucky-draw-logo" data-logo hidden>
                    <div class="lucky-draw-title" data-title>Quay số may mắn</div>
                </div>

                <div class="lucky-draw-prize">
                    <select class="form-select" data-prize-select aria-label="Giải đang quay"></select>
                    <div class="lucky-draw-left" data-prize-left></div>
                </div>

                <div class="lucky-draw-display" aria-live="polite">
                    <div class="lucky-draw-name" data-display-name>Sẵn sàng</div>
                    <div class="lucky-draw-meta" data-display-meta></div>
                </div>

                <button type="button" class="btn btn-primary btn-lg lucky-draw-spin" data-action="draw"><x-icon name="shuffle" class="me-2" />QUAY</button>

                <ol class="lucky-draw-winners" data-winners></ol>
            </div>
        </div>
    </div>
</div>

<template data-prize-row>
    <div class="input-group">
        <input type="text" class="form-control" data-prize-name maxlength="60" aria-label="Tên giải">
        <input type="number" class="form-control lucky-draw-count" data-prize-count min="1" max="999" aria-label="Số lượng">
        <button type="button" class="btn btn-outline-secondary" data-action="remove-prize" aria-label="Xoá giải"><x-icon name="trash-2" /></button>
    </div>
</template>

<template data-winner-row>
    <li>
        <span data-winner-text></span>
        <button type="button" class="btn btn-sm lucky-draw-absent" data-action="absent" aria-label="Vắng mặt, quay lại"><x-icon name="x" /></button>
    </li>
</template>

@push('scripts')
    @vite('resources/js/tools/lucky-draw.js')
@endpush
@endsection
