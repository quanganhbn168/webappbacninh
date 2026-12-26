{{-- Process along a line: items are [title, text]. --}}
@props(['items' => [
    ['Tiếp nhận và tư vấn', 'Trao đổi về sản phẩm, khách hàng mục tiêu và mục đích của website.'],
    ['Báo giá, ký hợp đồng', 'Thống nhất hạng mục, chi phí và tiến độ thực hiện.'],
    ['Thiết kế và lập trình', 'Gửi bản xem trước, tiếp nhận góp ý và hoàn thiện.'],
    ['Kiểm thử, bàn giao', 'Kiểm tra trên điện thoại và máy tính, hướng dẫn quản trị.'],
    ['Bảo trì, hỗ trợ', 'Hỗ trợ kỹ thuật, sao lưu và cập nhật theo gói dịch vụ.'],
]])
<ol {{ $attributes->merge(['class' => 'steps']) }}>
    @foreach ($items as [$title, $text])
        <li class="step">
            <h3>{{ $title }}</h3>
            <p>{{ $text }}</p>
        </li>
    @endforeach
</ol>
