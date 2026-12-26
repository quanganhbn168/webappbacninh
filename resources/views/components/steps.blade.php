{{-- Process along a line: items are [title, text]. --}}
@props(['items' => [
    ['Nghe việc của anh chị', 'Bán gì, khách là ai, web để làm gì. Trao đổi qua điện thoại hoặc Zalo.'],
    ['Báo giá, ký hợp đồng', 'Ghi rõ làm những gì, bao nhiêu tiền, bao giờ xong.'],
    ['Thiết kế và làm web', 'Gửi bản xem trước, anh chị góp ý rồi sửa.'],
    ['Kiểm tra, bàn giao', 'Chạy thử trên điện thoại và máy tính, chỉ cách tự sửa bài.'],
    ['Trông web về sau', 'Có việc là gọi được người, sao lưu và cập nhật theo gói.'],
]])
<ol {{ $attributes->merge(['class' => 'steps']) }}>
    @foreach ($items as [$title, $text])
        <li class="step">
            <h3>{{ $title }}</h3>
            <p>{{ $text }}</p>
        </li>
    @endforeach
</ol>
