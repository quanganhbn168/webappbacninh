<?php

namespace App\Domain\Landing;

/**
 * Starting content of the layout that sells our own landing pages, in the look of the main site.
 * Prices are not typed here: "plan_group" names a group of the price table. A list left empty hides
 * its block. The texts say only what the landing app does today.
 */
final class OfferDefaults
{
    /** @return array{name: string, meta_title: string, meta_description: string, price: int, compare_price: null} */
    public static function sample(): array
    {
        return [
            'name' => 'Landing page cho sale',
            'meta_title' => 'Landing page cho sale bất động sản, ô tô',
            'meta_description' => 'Landing page cho sale nhà đất, ô tô: khách xem giá, tự tính tiền góp, để lại số. Theo mẫu có sẵn, làm trong 3 ngày, gồm tên miền.',
            'price' => 0,
            'compare_price' => null,
        ];
    }

    /** @return array{name: string, meta_title: string, meta_description: string, price: int, compare_price: null} */
    public static function teamSample(): array
    {
        return [
            'name' => 'Landing page cho nhóm sale',
            'meta_title' => 'Landing page cho nhóm sale, sàn bất động sản, đại lý ô tô',
            'meta_description' => 'Gói 10 và 30 landing page cho nhóm sale, sàn bất động sản, đại lý ô tô. Mỗi trang một dự án hoặc một sale, có số gọi và Zalo riêng.',
            'price' => 0,
            'compare_price' => null,
        ];
    }

    /** @return array<string, mixed> One page for one salesperson. */
    public static function content(): array
    {
        return [
            'plan_group' => 'landing_sale',
            'theme_ids' => [],

            'hero_eyebrow' => 'Cho sale nhà đất, ô tô',
            'hero_title' => 'Landing page cho sale',
            'hero_highlight' => 'khách thấy giá rồi để lại số',
            'hero_text' => 'Tiền quảng cáo đã trả, khách bấm vào phải thấy ngay giá, tự tính được tiền góp, rồi gọi hoặc để lại số cho anh chị.',

            'split_title' => null,
            'split_text' => null,
            'split_items' => [],

            'pains_title' => 'Quảng cáo có người bấm mà khách mất ở bốn chỗ này',
            'pains' => [
                ['title' => 'Khách bấm vào rồi thoát luôn', 'text' => 'Kéo mãi không thấy giá. Cú bấm đó anh chị vẫn phải trả tiền.', 'answer' => 'Mở ra là thấy giá, nút gọi và Zalo luôn nằm sẵn trên màn hình.'],
                ['title' => 'Hỏi giá, hỏi trả góp, rồi im', 'text' => 'Anh chị ngồi tính cho từng người, gửi xong thì họ không trả lời nữa.', 'answer' => 'Khách tự kéo giá, số tiền vay, số năm. Ai để lại số thì anh chị nhận luôn bảng tính của người đó.'],
                ['title' => 'Thấy số khách thì đã muộn', 'text' => 'Khách để lại số lúc tối, sáng hôm sau gọi thì bên khác đã gọi trước.', 'answer' => 'Khách vừa gửi số, Telegram của anh chị báo ngay.'],
                ['title' => 'Không biết quảng cáo nào ra khách', 'text' => 'Cuối tháng muốn cắt bớt tiền mà không biết nên cắt cái nào.', 'answer' => 'Khách đến từ Facebook, Google hay TikTok, chiến dịch nào, ghi ngay cạnh tên khách.'],
            ],

            'samples_title' => 'Mở thử mẫu, làm khách một lần',
            'samples_text' => 'Xem giá, kéo bảng tính, bấm thử nút gọi. Ưng mẫu nào, chúng tôi thay ảnh, giá, số điện thoại của anh chị vào đúng mẫu đó.',

            'price_title' => 'Một giá, gồm luôn tên miền',
            'price_text' => 'Mẫu nào cũng cùng một giá. Đặt cọc 50%, nửa còn lại trả khi trang làm xong.',
            'price_link_label' => 'Làm cho cả nhóm từ 10 trang',
            'price_link_url' => '/landing/cho-nhom-sale',

            'steps_title' => 'Gửi ảnh và giá, 3 ngày sau có trang để chạy',
            'steps' => [
                ['title' => 'Chọn mẫu', 'text' => 'Nhắn Zalo tên mẫu anh chị ưng, đặt cọc 50%.'],
                ['title' => 'Gửi thứ đang có', 'text' => 'Ảnh, bảng giá, số điện thoại. Thiếu phần nào thì trang tự ẩn phần đó.'],
                ['title' => 'Xem trên điện thoại', 'text' => 'Chúng tôi gửi link chạy thử. Chưa ưng thì sửa, được sửa 2 lần.'],
                ['title' => 'Chạy quảng cáo', 'text' => 'Dán link vào quảng cáo. Có khách để lại số là máy anh chị báo.'],
            ],

            'faq_title' => 'Nên biết trước khi đặt',
            'faqs' => [
                ['question' => 'Tên miền là của ai?', 'answer' => 'Của anh chị, đăng ký đứng tên anh chị. Sau này không dùng bên chúng tôi nữa thì anh chị mang tên miền đi. Giá đã gồm một tên miền .com hoặc .vn ở mức giá thường; tên đẹp giá cao hơn thì anh chị bù phần chênh, chúng tôi báo trước khi mua.'],
                ['question' => 'Khách để lại số thì xem ở đâu?', 'answer' => 'Chúng tôi gửi một link Telegram, anh chị bấm vào rồi bấm Start là xong. Từ đó có khách để lại số là máy báo ngay, bấm vào số để gọi hoặc mở Zalo của khách.'],
                ['question' => 'Sale khác dùng cùng mẫu thì có bị trùng không?', 'answer' => 'Trùng bố cục. Ảnh, chữ, giá, màu và tên miền là của riêng anh chị. Khách để lại số ở trang của ai thì chỉ người đó nhận.'],
                ['question' => 'Tiền chạy quảng cáo tính thế nào?', 'answer' => 'Anh chị nạp thẳng cho Facebook, Google, TikTok. Chúng tôi không thu thêm trên khoản đó.'],
            ],

            'form_title' => 'Anh chị đang bán dự án nào, dòng xe nào?',
            'form_text' => 'Để lại tên dự án hoặc dòng xe, chúng tôi gửi link mẫu hợp nhất để anh chị mở thử trên điện thoại. Ưng rồi mới cọc.',
            'form_need' => 'Landing page cho sale',
        ];
    }

    /** @return array<string, mixed> Packages of pages for a team; every key of content() is set. */
    public static function teamContent(): array
    {
        return [
            'plan_group' => 'landing_team',
            'theme_ids' => [],

            'hero_eyebrow' => 'Cho nhóm sale, sàn, đại lý xe',
            'hero_title' => 'Landing page cho nhóm sale',
            'hero_highlight' => 'mua 10 trang, chia cho cả nhóm',
            'hero_text' => 'Mỗi dự án một trang, hoặc mỗi sale một trang mang số của mình. Cùng một kiểu, cùng màu thương hiệu.',

            'split_title' => 'Mười trang chia thế nào cho đáng tiền?',
            'split_text' => 'Một trang là một dự án hoặc một dòng xe, in một số gọi và một Zalo. Chia theo dự án hay theo người là do nhóm chọn.',
            'split_items' => [
                ['icon' => 'building-2', 'title' => 'Mười dự án, mỗi dự án một trang', 'text' => 'Hợp với sàn bán nhiều dự án. Dự án nào mở bán thì lên trang đó trước.'],
                ['icon' => 'users', 'title' => 'Năm dự án, mỗi dự án hai sale', 'text' => 'Hai người cùng bán một dự án, mỗi người chạy quảng cáo về trang của mình.'],
                ['icon' => 'smartphone', 'title' => 'Mười sale, mỗi người một trang', 'text' => 'Cả nhóm bán chung một dự án. Khách bấm gọi là gặp đúng người đang chạy quảng cáo đó.'],
            ],

            'pains_title' => 'Mỗi người tự làm một kiểu thì nhóm mất gì?',
            'pains' => [
                ['title' => 'Cùng một sàn mà trang nào cũng khác', 'text' => 'Khách xem hai trang của hai sale, tưởng hai công ty khác nhau.', 'answer' => 'Cả nhóm dùng chung mẫu, chung màu và logo của sàn.'],
                ['title' => 'Khách gọi tới, không ai biết của ai', 'text' => 'Quảng cáo của người này, khách lại gọi vào số người khác.', 'answer' => 'Trang của ai in số và Zalo của người đó.'],
                ['title' => 'Mở bán rồi mà trang chưa xong', 'text' => 'Đợi thiết kế, đợi duyệt, qua mất mấy ngày khách đông nhất.', 'answer' => 'Mẫu có sẵn, gửi ảnh và bảng giá là làm, 3 ngày một trang.'],
                ['title' => 'Không biết tiền quảng cáo đi đâu', 'text' => 'Cuối tháng cộng lại, không rõ dự án nào, quảng cáo nào ra khách.', 'answer' => 'Mỗi khách ghi rõ đến từ trang nào, Facebook, Google hay TikTok, chiến dịch nào.'],
            ],

            'samples_title' => 'Mở thử mẫu, làm khách một lần',
            'samples_text' => 'Xem giá, kéo bảng tính, bấm thử nút gọi. Nhóm ưng mẫu nào, chúng tôi thay ảnh, giá, logo của sàn vào đúng mẫu đó.',

            'price_title' => 'Mua theo gói, mỗi trang rẻ hơn làm lẻ',
            'price_text' => 'Cần dưới 10 trang thì xem giá làm lẻ ở trang dịch vụ.',
            'price_link_label' => 'Giá làm lẻ và thiết kế riêng',
            'price_link_url' => '/dich-vu/landing-page',

            'steps_title' => 'Từ lúc chốt gói tới lúc cả nhóm có trang',
            'steps' => [
                ['title' => 'Chốt gói và mẫu', 'text' => 'Chọn mẫu, màu và logo dùng chung cho cả nhóm.'],
                ['title' => 'Gửi danh sách', 'text' => 'Dự án nào, ai phụ trách, số điện thoại và Zalo của từng người.'],
                ['title' => 'Làm trang đầu tiên', 'text' => 'Xem trên điện thoại, góp ý. Các trang sau theo đúng trang này.'],
                ['title' => 'Lên dần các trang còn lại', 'text' => 'Dự án nào mở bán trước thì làm trước.'],
            ],

            'faq_title' => 'Trưởng nhóm hay hỏi',
            'faqs' => [
                ['question' => 'Mười sale bán cùng một dự án thì tính mấy trang?', 'answer' => 'Mỗi trang in một số gọi và một Zalo. Muốn cả mười người có trang mang số của mình thì là mười trang. Muốn một trang chung, khách gọi về một số, thì chỉ tính một trang.'],
                ['question' => 'Khách để lại số thì ai nhận?', 'answer' => 'Tin báo về nhóm Telegram của anh chị, ghi rõ khách đến từ trang nào và quảng cáo nào. Khách bấm nút gọi hoặc Zalo thì tới thẳng số in trên trang đó.'],
                ['question' => 'Có phải lên đủ các trang ngay một lúc không?', 'answer' => 'Không. Dự án nào mở bán thì gửi ảnh và bảng giá, chúng tôi làm trang đó trước.'],
                ['question' => 'Gói chưa gồm hosting và tên miền là sao?', 'answer' => 'Nhóm đã có máy chủ, tên miền thì dùng luôn của mình. Chưa có thì chúng tôi lo, giá từng khoản ghi ở trang Bảng giá và trong báo giá.'],
            ],

            'form_title' => 'Nhóm mình mấy người, đang bán mấy dự án?',
            'form_text' => 'Cho chúng tôi hai con số đó, chúng tôi tính giúp cần mấy trang, chia thế nào và hết bao nhiêu.',
            'form_need' => 'Landing page cho nhóm sale',
        ];
    }
}
