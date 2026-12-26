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
    private const BANNERS = [
        'home' => [
            'banner_eyebrow' => 'Web làm xong vẫn có người lo',
            'banner_title' => 'Thiết kế website tại Bắc Ninh cho doanh nghiệp, vận hành trọn gói',
            'banner_highlight' => null,
            'banner_subtitle' => 'Website đẹp, mở nhanh, làm đúng chuẩn Google. Bàn giao rồi chúng tôi vẫn lo tiếp: sao lưu, sửa lỗi, cập nhật nội dung, để anh chị yên tâm bán hàng.',
        ],
        'services' => [
            'banner_eyebrow' => 'Cần việc nào lấy việc đó',
            'banner_title' => 'Dịch vụ website và phần mềm',
            'banner_highlight' => 'cho doanh nghiệp Bắc Ninh',
            'banner_subtitle' => 'Làm web, trông web, chạy quảng cáo, viết phần mềm riêng. Có hợp đồng, có người chịu trách nhiệm từ đầu tới cuối.',
        ],
        'hosting' => [
            'banner_title' => 'Hosting, tên miền và email doanh nghiệp',
            'banner_highlight' => 'tại Bắc Ninh',
            'banner_subtitle' => 'Chỗ đặt web, địa chỉ web và email theo tên công ty, gom về một nơi trông. Có việc gì cũng chỉ gọi một số.',
        ],
        'themes' => [
            'banner_eyebrow' => 'Kho giao diện website',
            'banner_title' => 'Thiết kế website theo mẫu',
            'banner_subtitle' => 'Chọn mẫu gần nhu cầu, chúng tôi đổi logo, màu sắc, nội dung và chức năng theo doanh nghiệp.',
        ],
        'projects' => [
            'banner_title' => 'Dự án website và phần mềm',
            'banner_highlight' => 'chúng tôi đã làm xong',
            'banner_subtitle' => 'Web du lịch, web dịch vụ, landing page và phần mềm quản lý. Bấm vào từng dự án để xem chúng tôi đã làm những gì.',
        ],
        'pricing' => [
            'banner_title' => 'Bảng giá làm website và trông website',
            'banner_highlight' => 'để anh chị tính trước',
            'banner_subtitle' => 'Gói nào gồm những gì đều ghi rõ. Phần nào phát sinh, chúng tôi báo trước, anh chị đồng ý mới làm.',
        ],
        'articles' => [
            'banner_title' => 'Kiến thức làm web',
            'banner_highlight' => 'nên đọc trước khi bỏ tiền',
            'banner_subtitle' => 'Tên miền, hosting, giá cả, SEO: viết cho người không rành kỹ thuật, đọc xong là tự quyết được.',
        ],
        'tools' => [
            'banner_eyebrow' => 'Miễn phí cho doanh nghiệp',
            'banner_title' => 'Công cụ miễn phí',
            'banner_highlight' => 'dùng ngay trên trình duyệt',
            'banner_subtitle' => 'Tính thuế TNCN, thuế hộ kinh doanh, thuế doanh nghiệp, tạo mã QR, xem lịch vạn niên, lấy ảnh cover video… Không cần đăng ký, không cài đặt.',
        ],
        'contact' => [
            'banner_title' => 'Liên hệ WebApp Bắc Ninh',
            'banner_highlight' => 'kể việc anh chị cần làm',
            'banner_subtitle' => 'Gọi, nhắn Zalo hoặc để lại số. Chúng tôi hỏi thêm vài câu rồi nói cách làm và báo giá.',
        ],
        'about' => [
            'banner_eyebrow' => 'Về WebApp Bắc Ninh',
            'banner_title' => 'Chúng tôi làm website, rồi ở lại trông website.',
            'banner_subtitle' => 'Web dễ hiểu, dễ dùng, anh chị tự sửa được. Xong rồi vẫn có người lo máy chủ, nội dung, SEO và viết thêm phần mềm khi cần tới.',
        ],
        'agency' => [
            'banner_eyebrow' => 'Dành cho agency, studio',
            'banner_title' => 'Anh chị lo khách hàng. Chúng tôi lo phần website.',
            'banner_subtitle' => 'Nhận làm web, landing page, sửa lỗi, trông web hoặc từng phần riêng, dưới tên thương hiệu của anh chị.',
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
