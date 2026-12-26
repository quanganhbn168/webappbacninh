<?php

namespace Database\Seeders;

use App\Domain\Pages\SitePages;
use App\Models\Page;
use Illuminate\Database\Seeder;

class PageSeeder extends Seeder
{
    /** The SEO texts written for the main pages; the others use the defaults in SitePages. */
    private const SEO = [
        'terms' => [
            'meta_description' => 'Điều khoản áp dụng khi truy cập website, sử dụng nội dung và gửi yêu cầu dịch vụ tới WebApp Bắc Ninh.',
        ],
        'warranty' => [
            'meta_description' => 'Phạm vi bảo hành, hỗ trợ kỹ thuật và xử lý yêu cầu sau bàn giao website của WebApp Bắc Ninh.',
        ],
        'payment-process' => [
            'meta_description' => 'Các bước xác nhận phạm vi, đặt cọc, nghiệm thu và thanh toán khi triển khai website cùng WebApp Bắc Ninh.',
        ],
        'about' => [
            'meta_title' => 'Giới thiệu WebApp Bắc Ninh',
            'meta_description' => 'WebApp Bắc Ninh tập trung thiết kế website, đồng hành vận hành nội dung và triển khai kỹ thuật phù hợp doanh nghiệp nhỏ và vừa.',
        ],
        'agency' => [
            'meta_title' => 'Hợp tác kỹ thuật và gia công website cho Agency',
            'meta_description' => 'Nhận triển khai website, landing page, bảo trì và module kỹ thuật theo hình thức giới thiệu khách, đồng triển khai hoặc white-label.',
        ],
        'articles' => [
            'meta_title' => 'Kiến thức website, SEO và vận hành',
            'meta_description' => 'Bài viết thực dụng về thiết kế website, SEO nền tảng, hosting, bảo trì, quản trị nội dung và vận hành số cho doanh nghiệp.',
        ],
        'contact' => [
            'meta_title' => 'Liên hệ tư vấn website',
            'meta_description' => 'Liên hệ WebApp Bắc Ninh để tư vấn thiết kế website, kho giao diện, hosting, bảo trì, SEO, nội dung và hợp tác kỹ thuật.',
        ],
        'home' => [
            'meta_title' => 'Thiết kế website doanh nghiệp và bảo trì hạ tầng tại Bắc Ninh',
            'meta_description' => 'WebApp Bắc Ninh thiết kế website doanh nghiệp chuẩn SEO kỹ thuật, quản trị VPS, sao lưu và bảo trì định kỳ. Kiểm tra sức khỏe website miễn phí.',
        ],
        'pricing' => [
            'meta_title' => 'Bảng giá thiết kế website và vận hành',
            'meta_description' => 'Tham khảo các gói thiết kế website, hosting, bảo trì, đăng bài, SEO và vận hành nội dung của WebApp Bắc Ninh.',
        ],
        'projects' => [
            'meta_title' => 'Dự án website và phần mềm đã triển khai',
            'meta_description' => 'Tham khảo các dự án website doanh nghiệp, website bán hàng, landing page, website giáo dục, du lịch và hệ thống quản lý của WebApp Bắc Ninh.',
        ],
        'themes' => [
            'meta_title' => 'Kho giao diện website theo ngành',
            'meta_description' => 'Khám phá kho giao diện website doanh nghiệp, bán hàng, landing page và website theo ngành. Lọc nhanh theo nhu cầu, lĩnh vực và mức đầu tư.',
        ],
    ];

    /** The heading block at the top of each page; the title and highlight together are its H1. */
    public const BANNERS = [
        'home' => [
            'banner_eyebrow' => 'Thiết kế, quản trị và bảo trì website',
            'banner_title' => 'Thiết kế website tại Bắc Ninh cho doanh nghiệp, vận hành trọn gói',
            'banner_highlight' => null,
            'banner_subtitle' => 'Website chuẩn SEO, tải nhanh, tối ưu chuyển đổi. Sau bàn giao, chúng tôi tiếp tục đồng hành: sao lưu dữ liệu, xử lý sự cố và cập nhật nội dung định kỳ.',
        ],
        'services' => [
            'banner_eyebrow' => 'Dịch vụ của WebApp Bắc Ninh',
            'banner_title' => 'Dịch vụ website và phần mềm',
            'banner_highlight' => 'cho doanh nghiệp Bắc Ninh',
            'banner_subtitle' => 'Thiết kế website, quản trị và bảo trì, SEO, quảng cáo, phát triển phần mềm theo yêu cầu. Hợp đồng rõ ràng, một đầu mối phụ trách xuyên suốt dự án.',
        ],
        'hosting' => [
            'banner_title' => 'Hosting, tên miền và email doanh nghiệp',
            'banner_highlight' => 'tại Bắc Ninh',
            'banner_subtitle' => 'Quản lý tập trung hosting, tên miền và email theo tên miền công ty. Cấu hình đồng bộ, một đầu mối hỗ trợ kỹ thuật.',
        ],
        'themes' => [
            'banner_eyebrow' => 'Kho giao diện website',
            'banner_title' => 'Thiết kế website theo mẫu',
            'banner_subtitle' => 'Chọn mẫu gần nhu cầu, chúng tôi đổi logo, màu sắc, nội dung và chức năng theo doanh nghiệp.',
        ],
        'projects' => [
            'banner_title' => 'Dự án website và phần mềm',
            'banner_highlight' => 'đã triển khai',
            'banner_subtitle' => 'Website du lịch, dịch vụ, landing page và phần mềm quản lý. Xem chi tiết hạng mục và giải pháp trong từng dự án.',
        ],
        'pricing' => [
            'banner_title' => 'Bảng giá thiết kế website',
            'banner_highlight' => 'và dịch vụ quản trị, bảo trì',
            'banner_subtitle' => 'Chi phí minh bạch, hạng mục rõ ràng trong từng gói. Mọi phát sinh đều được báo giá và xác nhận trước khi triển khai.',
        ],
        'articles' => [
            'banner_title' => 'Kiến thức website và SEO',
            'banner_highlight' => 'dành cho doanh nghiệp',
            'banner_subtitle' => 'Kinh nghiệm chọn tên miền, hosting, dự trù chi phí và làm SEO, trình bày dễ hiểu cho người không chuyên kỹ thuật.',
        ],
        'tools' => [
            'banner_eyebrow' => 'Miễn phí cho doanh nghiệp',
            'banner_title' => 'Công cụ miễn phí',
            'banner_highlight' => 'dùng ngay trên trình duyệt',
            'banner_subtitle' => 'Tính thuế TNCN, thuế hộ kinh doanh, thuế doanh nghiệp, tạo mã QR, xem lịch vạn niên, lấy ảnh cover video… Không cần đăng ký, không cài đặt.',
        ],
        'contact' => [
            'banner_title' => 'Liên hệ WebApp Bắc Ninh',
            'banner_highlight' => 'để được tư vấn miễn phí',
            'banner_subtitle' => 'Gọi hotline, nhắn Zalo hoặc để lại số điện thoại. Chúng tôi trao đổi nhu cầu, đề xuất giải pháp và gửi báo giá chi tiết.',
        ],
        'about' => [
            'banner_eyebrow' => 'Về WebApp Bắc Ninh',
            'banner_title' => 'Thiết kế website và đồng hành vận hành lâu dài.',
            'banner_subtitle' => 'Website dễ sử dụng, dễ quản trị. Sau bàn giao, chúng tôi tiếp tục hỗ trợ hạ tầng, nội dung, SEO và phát triển thêm phần mềm khi doanh nghiệp cần.',
        ],
        'agency' => [
            'banner_eyebrow' => 'Dành cho agency, studio',
            'banner_title' => 'Đối tác kỹ thuật website cho agency.',
            'banner_subtitle' => 'Triển khai website, landing page, bảo trì hoặc từng hạng mục riêng dưới thương hiệu của agency (white-label).',
        ],
        'privacy' => [
            'banner_title' => 'Chính sách bảo mật thông tin',
            'banner_eyebrow' => 'THÔNG TIN VÀ CHÍNH SÁCH',
            'banner_subtitle' => 'WebApp Bắc Ninh tôn trọng quyền riêng tư của khách hàng. Chính sách này giải thích loại thông tin có thể được tiếp nhận, mục đích sử dụng và cách khách hàng yêu cầu kiểm tra hoặc điều chỉnh dữ liệu đã cung cấp.',
        ],
        'terms' => [
            'banner_title' => 'Điều khoản sử dụng website',
            'banner_eyebrow' => 'THÔNG TIN VÀ CHÍNH SÁCH',
            'banner_subtitle' => 'Khi truy cập và sử dụng website WebApp Bắc Ninh, người dùng được hiểu là đã đọc và đồng ý tuân thủ các điều khoản dưới đây. Các nội dung báo giá, phạm vi triển khai và nghĩa vụ cụ thể của từng dự án sẽ được xác nhận riêng.',
        ],
        'warranty' => [
            'banner_title' => 'Chính sách bảo hành và hỗ trợ',
            'banner_eyebrow' => 'THÔNG TIN VÀ CHÍNH SÁCH',
            'banner_subtitle' => 'Chính sách này mô tả nguyên tắc bảo hành đối với website và hạng mục kỹ thuật do WebApp Bắc Ninh trực tiếp triển khai. Thời hạn và phạm vi cụ thể của từng dự án sẽ được ghi trong báo giá hoặc biên bản bàn giao.',
        ],
        'payment-process' => [
            'banner_title' => 'Quy trình thanh toán và triển khai',
            'banner_eyebrow' => 'THÔNG TIN VÀ CHÍNH SÁCH',
            'banner_subtitle' => 'Quy trình thanh toán được chia theo từng giai đoạn nhằm bảo đảm hai bên cùng kiểm soát phạm vi, tiến độ và chất lượng bàn giao. Tỷ lệ cụ thể có thể thay đổi theo quy mô dự án và sẽ được ghi trong báo giá.',
        ],
    ];

    /**
     * One record per fixed page, for SEO and the banner; records edited in the admin are kept.
     */
    public function run(): void
    {
        foreach (array_keys(SitePages::PAGES) as $key) {
            Page::query()->firstOrCreate(['key' => $key], ['title' => SitePages::title($key)] + (self::SEO[$key] ?? []) + (self::BANNERS[$key] ?? []));
        }
    }
}
