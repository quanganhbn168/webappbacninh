<?php

use App\Models\Page;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * The banners of the other pages now speak the way the home page does. Each page is [before, after],
 * in the order of COLUMNS; a page whose banner was edited in the admin is left alone.
 */
return new class extends Migration
{
    private const COLUMNS = ['banner_eyebrow', 'banner_title', 'banner_highlight', 'banner_subtitle'];

    private const TEXTS = [
        'services' => [
            ['Dịch vụ WebApp Bắc Ninh', 'Giải pháp dịch vụ toàn diện', 'cho doanh nghiệp', 'Chúng tôi cung cấp dịch vụ thiết kế website, phát triển phần mềm, CRM, booking, SEO, quảng cáo và vận hành số, giúp doanh nghiệp tối ưu quy trình, tăng trưởng bền vững với sự đồng hành lâu dài.'],
            ['Cần việc nào lấy việc đó', 'Dịch vụ website và phần mềm', 'cho doanh nghiệp Bắc Ninh', 'Làm web, trông web, chạy quảng cáo, viết phần mềm riêng. Có hợp đồng, có người chịu trách nhiệm từ đầu tới cuối.'],
        ],
        'hosting' => [
            [null, 'Hosting, tên miền và email doanh nghiệp', 'tại Bắc Ninh', 'WebApp Bắc Ninh cung cấp giải pháp Hosting, Domain, Email doanh nghiệp và cấu hình kỹ thuật đồng bộ, giúp website của bạn hoạt động ổn định, nhanh chóng và an toàn.'],
            [null, 'Hosting, tên miền và email doanh nghiệp', 'tại Bắc Ninh', 'Chỗ đặt web, địa chỉ web và email theo tên công ty, gom về một nơi trông. Có việc gì cũng chỉ gọi một số.'],
        ],
        'projects' => [
            [null, 'Dự án tiêu biểu', 'Từ ý tưởng đến giải pháp thực tế', 'Khám phá các hướng triển khai website và phần mềm cho doanh nghiệp. Từ những ý tưởng ban đầu đến các giải pháp website, phần mềm hiệu quả và bền vững.'],
            [null, 'Dự án website và phần mềm', 'chúng tôi đã làm xong', 'Web du lịch, web dịch vụ, landing page và phần mềm quản lý. Bấm vào từng dự án để xem chúng tôi đã làm những gì.'],
        ],
        'pricing' => [
            [null, 'Bảng giá dịch vụ', 'Minh bạch – Linh hoạt – Phù hợp', 'Lựa chọn giải pháp phù hợp với mục tiêu và ngân sách của doanh nghiệp. Chúng tôi luôn tư vấn chi tiết, tối ưu chi phí và đồng hành lâu dài.'],
            [null, 'Bảng giá làm website và trông website', 'để anh chị tính trước', 'Gói nào gồm những gì đều ghi rõ. Phần nào phát sinh, chúng tôi báo trước, anh chị đồng ý mới làm.'],
        ],
        'articles' => [
            [null, 'Kiến thức', 'Đồng hành cùng doanh nghiệp', 'Chia sẻ kiến thức hữu ích về website, phần mềm, marketing và vận hành số, giúp doanh nghiệp bắt kịp xu hướng và phát triển bền vững.'],
            [null, 'Kiến thức làm web', 'nên đọc trước khi bỏ tiền', 'Tên miền, hosting, giá cả, SEO: viết cho người không rành kỹ thuật, đọc xong là tự quyết được.'],
        ],
        'contact' => [
            [null, 'Liên hệ với chúng tôi', 'Cùng bắt đầu dự án của bạn', 'Chúng tôi luôn sẵn sàng lắng nghe và đồng hành cùng bạn trong việc xây dựng website, phát triển phần mềm và triển khai các giải pháp vận hành số hiệu quả cho doanh nghiệp.'],
            [null, 'Liên hệ WebApp Bắc Ninh', 'kể việc anh chị cần làm', 'Gọi, nhắn Zalo hoặc để lại số. Chúng tôi hỏi thêm vài câu rồi nói cách làm và báo giá.'],
        ],
        'about' => [
            ['WebApp Bắc Ninh', 'Thiết kế website và đồng hành vận hành cho doanh nghiệp', null, 'Chúng tôi tập trung vào website dễ hiểu, dễ sử dụng và có thể tiếp tục phát triển bằng nội dung, SEO, tích hợp và phần mềm khi doanh nghiệp thực sự cần.'],
            ['Về WebApp Bắc Ninh', 'Chúng tôi làm website, rồi ở lại trông website.', null, 'Web dễ hiểu, dễ dùng, anh chị tự sửa được. Xong rồi vẫn có người lo máy chủ, nội dung, SEO và viết thêm phần mềm khi cần tới.'],
        ],
        'agency' => [
            ['Đối tác kỹ thuật phía sau', 'Agency tập trung khách hàng. Chúng tôi phụ trách phần website.', null, 'Nhận triển khai website, landing page, bảo trì hoặc từng module theo hình thức giới thiệu khách, đồng triển khai và white-label.'],
            ['Dành cho agency, studio', 'Anh chị lo khách hàng. Chúng tôi lo phần website.', null, 'Nhận làm web, landing page, sửa lỗi, trông web hoặc từng phần riêng, dưới tên thương hiệu của anh chị.'],
        ],
    ];

    public function up(): void
    {
        foreach (self::TEXTS as $key => [$before, $after]) {
            $this->change($key, $before, $after);
        }
    }

    public function down(): void
    {
        foreach (self::TEXTS as $key => [$before, $after]) {
            $this->change($key, $after, $before);
        }
    }

    private function change(string $key, array $from, array $to): void
    {
        DB::table('pages')->where('key', $key)->where(array_combine(self::COLUMNS, $from))
            ->update(array_combine(self::COLUMNS, $to) + ['updated_at' => now()]);
        Cache::forget(Page::cacheKey($key));
    }
};
