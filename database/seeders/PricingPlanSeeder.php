<?php

namespace Database\Seeders;

use App\Domain\Pricing\Comparison;
use App\Models\PricingPlan;
use App\Models\Service;
use Illuminate\Database\Seeder;
use Illuminate\Support\Arr;

class PricingPlanSeeder extends Seeder
{
    /** Services that show the plans of "website-doanh-nghiep" too. */
    private const INDUSTRIES = ['website-san-xuat', 'website-noi-that', 'website-du-lich', 'website-nha-hang', 'website-spa', 'website-giao-duc'];

    /** A single page, and the packages sold to teams, on the other landing page services. */
    private const LANDINGS = ['landing-page', 'landing-page-bat-dong-san', 'landing-page-o-to', 'landing-page-ban-san-pham'];

    private const FRAMEWORK = ['Giỏ hàng, voucher, đặt hàng COD', 'Làm trong 3 ngày một trang', 'Sửa 2 lần', 'Chưa gồm hosting và tên miền'];

    /** The packages of 10 and 30 pages: sold to teams, most of which sell homes or cars, not goods in a cart. */
    private const TEAM_FEATURES = ['Làm trong 3 ngày một trang', 'Mỗi trang sửa 2 lần', 'Bán hàng thì có sẵn giỏ hàng, voucher, COD', 'Chưa gồm hosting và tên miền'];

    /** What sets the plans of a service apart: [question, answer for each plan in the order of "plans"]. */
    private const COMPARISONS = [
        'website-doanh-nghiep' => [
            'plans' => ['Website Doanh nghiệp B2B', 'Website Cao cấp / Hệ thống'],
            'rows' => [
                ['Hợp với', 'Doanh nghiệp vừa và nhỏ', 'Nghiệp vụ riêng'],
                ['Thiết kế theo yêu cầu', 'Có', 'Có'],
                ['Xem tốt trên điện thoại', 'Có', 'Có'],
                ['Form nhận khách', 'Có', 'Có'],
                ['Chuẩn SEO cơ bản', 'Có', 'Có'],
                ['Tính năng nâng cao', 'Theo gói', 'Có'],
                ['Nối với phần mềm khác', null, 'Có'],
                ['Bảo mật nâng cao', null, 'Có'],
                ['Hỗ trợ kỹ thuật', '12 tháng', 'Theo hợp đồng'],
            ],
        ],
        'hosting' => [
            'plans' => ['Hosting Basic', 'Hosting Business', 'Hosting Pro'],
            'rows' => [
                ['Hợp với', 'Landing page, web nhỏ', 'Web doanh nghiệp', 'Web lớn, đông khách'],
                ['Dung lượng SSD', '5GB', '15GB', '30GB'],
                ['Băng thông', 'Không giới hạn', 'Không giới hạn', 'Không giới hạn'],
                ['SSL miễn phí', 'Có', 'Có', 'Có'],
                ['Email theo tên công ty', null, '5 tài khoản', '10 tài khoản'],
                ['Sao lưu', 'Định kỳ', 'Hằng ngày', 'Nhiều phiên bản'],
            ],
        ],
        'hosting-bao-tri-website' => [
            'plans' => ['Bảo trì Cơ bản', 'Bảo trì Tiêu chuẩn', 'Bảo trì Toàn diện'],
            'rows' => [
                ['Hợp với', 'Web ít cập nhật', 'Có nội dung mới mỗi tháng', 'Chạy quảng cáo, cần SEO'],
                ['Sao lưu dữ liệu định kỳ', 'Có', 'Có', 'Có'],
                ['Theo dõi web hoạt động', 'Có', 'Có', 'Có'],
                ['Xử lý lỗi kỹ thuật', 'Có', 'Có', 'Có'],
                ['Sửa nội dung', 'Cập nhật nhỏ', 'Hằng tháng', 'Hằng tháng'],
                ['Quản trị VPS tốc độ cao', null, 'Có', 'Có'],
                ['Theo dõi Search Console', null, 'Có', 'Có'],
                ['Tối ưu tốc độ, SEO kỹ thuật', null, null, 'Có'],
                ['Báo cáo hằng tháng', null, null, 'Có'],
                ['Ưu tiên hỗ trợ', null, null, 'Có'],
            ],
        ],
    ];

    /**
     * Creates the reference plans once; plans edited in the admin are never overwritten.
     */
    public function run(): void
    {
        foreach ($this->plans() as $order => $plan) {
            if (! PricingPlan::query()->where('name', $plan['name'])->exists()) {
                PricingPlan::query()->create(Arr::except($plan, ['service', 'also']) + ['order' => $order + 1, 'is_active' => true]);
            }
        }

        $this->assign();
        $this->compare();
    }

    /** Gives each reference plan that belongs to no service yet its own one, and the others that show it. */
    public function assign(): void
    {
        $services = Service::query()->pluck('id', 'slug');

        foreach ($this->plans() as $row) {
            $plan = PricingPlan::query()->where('name', $row['name'])->whereNull('service_id')->first();
            if ($plan && isset($services[$row['service']])) {
                $plan->update(['service_id' => $services[$row['service']]]);
                $plan->services()->syncWithoutDetaching($services->only($row['also'] ?? [])->values());
            }
        }
    }

    /** Fills the comparison of the services that have none; one edited in the admin is left alone. */
    public function compare(): void
    {
        foreach (self::COMPARISONS as $slug => ['plans' => $names, 'rows' => $rows]) {
            $service = Service::query()->where('slug', $slug)->whereNull('comparison')->first();
            $ids = $service?->pricingPlans()->whereIn('name', $names)->pluck('pricing_plans.id', 'name');
            if (! $ids || $ids->count() !== count($names)) {
                continue;
            }

            $keys = array_map(fn (string $name): string => Comparison::key($ids[$name]), $names);
            $service->update(['comparison' => array_map(fn (array $row): array => [
                'label' => $row[0], 'values' => array_combine($keys, array_slice($row, 1)),
            ], $rows)]);
        }
    }

    /**
     * Every plan with the service it belongs to; "also" are the services that show it as well.
     *
     * @return array<int, array<string, mixed>>
     */
    private function plans(): array
    {
        return [
            ['service' => 'website-doanh-nghiep', 'also' => self::INDUSTRIES, 'name' => 'Website Doanh nghiệp B2B', 'price_prefix' => 'Từ', 'price' => '10.000.000đ', 'is_featured' => true, 'badge' => 'Phổ biến nhất',
                'summary' => 'Giới thiệu công ty, sản phẩm và nhận yêu cầu báo giá. Chi phí tăng theo số trang và tính năng.',
                'features' => ['Giao diện chuẩn nhận diện thương hiệu', 'Cấu trúc SEO kỹ thuật và Schema', 'Dễ dàng quản trị', 'Hỗ trợ 12 tháng']],
            ['service' => 'website-doanh-nghiep', 'also' => self::INDUSTRIES, 'name' => 'Website Cao cấp / Hệ thống', 'price_prefix' => 'Từ', 'price' => '22.000.000đ',
                'summary' => 'Khi website cần nối phần mềm, API hoặc chạy theo quy trình riêng.',
                'features' => ['Theo yêu cầu riêng', 'Tích hợp phần mềm, API', 'Bảo mật & hiệu năng cao', 'Hỗ trợ lâu dài']],
            ['service' => 'thue-website-tron-goi', 'name' => 'Thuê Website trọn gói (WaaS)', 'price_prefix' => 'Từ', 'price' => '1.500.000đ', 'price_suffix' => '/tháng',
                'summary' => 'Trả theo tháng, không cần đầu tư lớn lúc đầu.',
                'features' => ['Bộ khung chuẩn ngành, triển khai nhanh', 'Đã gồm hạ tầng và vận hành', 'Không tốn chi phí đầu tư ban đầu lớn', 'Hỗ trợ chỉnh sửa nội dung']],
            ['service' => 'landing-page-cho-sale', 'also' => ['landing-page-bat-dong-san', 'landing-page-o-to'], 'name' => 'Trọn gói cho sale', 'price' => '1.900.000đ', 'price_suffix' => 'năm đầu',
                'summary' => 'Giá ưu đãi tới hết 31/01/2027 hoặc khi hết 20 suất, sau đó 3.000.000đ.', 'cta_label' => 'Giữ giá này',
                'features' => ['Một trang theo mẫu có sẵn, làm trong 3 ngày, sửa 2 lần', 'Gồm tên miền và 12 tháng chạy trang', 'Từ năm thứ hai 700.000đ/năm, gồm gia hạn tên miền', 'Bán hết hàng, đổi sang dự án khác: 900.000đ/lần']],
            ['service' => 'landing-page', 'also' => ['landing-page-ban-san-pham'], 'name' => 'Theo khung có sẵn', 'price' => '3.000.000đ', 'price_suffix' => '/trang', 'cta_label' => 'Nhận báo giá',
                'summary' => 'Cần một trang để chạy quảng cáo ngay.', 'features' => self::FRAMEWORK],
            ['service' => 'landing-page-cho-nhom-sale', 'also' => self::LANDINGS, 'name' => 'Gói 10 trang theo khung', 'price' => '20.000.000đ', 'cta_label' => 'Nhận báo giá', 'is_featured' => true, 'badge' => 'Tiết kiệm 10 triệu',
                'summary' => 'Chạy nhiều sản phẩm hoặc thử nhiều mẫu quảng cáo.', 'features' => self::TEAM_FEATURES],
            ['service' => 'landing-page-cho-nhom-sale', 'also' => self::LANDINGS, 'name' => 'Gói 30 trang theo khung', 'price' => '54.000.000đ', 'cta_label' => 'Nhận báo giá',
                'summary' => 'Tiết kiệm 36 triệu so với làm lẻ từng trang.', 'features' => self::TEAM_FEATURES],
            ['service' => 'landing-page', 'also' => self::LANDINGS, 'name' => 'Thiết kế riêng', 'price_prefix' => 'Từ', 'price' => '3.500.000đ', 'price_suffix' => '/trang', 'cta_label' => 'Nhận báo giá',
                'summary' => 'Giao diện làm riêng theo thương hiệu và chiến dịch.',
                'features' => ['Thiết kế theo yêu cầu', 'Tối ưu hiển thị đa thiết bị', 'Tích hợp form, tracking']],
            ['service' => 'phan-mem', 'name' => 'CRM & Phần mềm theo yêu cầu', 'price' => 'Liên hệ', 'cta_label' => 'Nhận báo giá',
                'summary' => 'Báo giá theo phạm vi nghiệp vụ',
                'features' => ['Khảo sát quy trình thực tế', 'Phân quyền & quản lý dữ liệu', 'Tích hợp hệ thống theo nhu cầu', 'Bàn giao và đào tạo sử dụng']],
            ['service' => 'hosting', 'name' => 'Hosting Basic', 'price' => '1.500.000đ', 'price_suffix' => '/năm', 'cta_label' => 'Đăng ký ngay',
                'summary' => 'Phù hợp landing page, website nhỏ',
                'features' => ['Dung lượng 5GB SSD', 'Băng thông không giới hạn', 'SSL miễn phí', 'Backup định kỳ']],
            ['service' => 'hosting', 'name' => 'Hosting Business', 'price' => '2.500.000đ', 'price_suffix' => '/năm', 'cta_label' => 'Đăng ký ngay', 'is_featured' => true, 'badge' => 'Phổ biến nhất',
                'summary' => 'Phù hợp website doanh nghiệp',
                'features' => ['Dung lượng 15GB SSD', 'Băng thông không giới hạn', 'SSL miễn phí', 'Email doanh nghiệp (5 tài khoản)', 'Backup hằng ngày']],
            ['service' => 'hosting', 'name' => 'Hosting Pro', 'price' => '4.500.000đ', 'price_suffix' => '/năm', 'cta_label' => 'Đăng ký ngay',
                'summary' => 'Phù hợp website lớn, traffic cao',
                'features' => ['Dung lượng 30GB SSD', 'Băng thông không giới hạn', 'SSL miễn phí', 'Email doanh nghiệp (10 tài khoản)', 'Backup nhiều phiên bản']],
            ['service' => 'ten-mien', 'name' => 'Tên miền', 'icon' => 'globe', 'price' => 'Theo giá thị trường',
                'summary' => 'Địa chỉ website và email theo tên doanh nghiệp.',
                'features' => ['Đăng ký mới và gia hạn', 'Cấu hình DNS cho website và email', 'Hỗ trợ chuyển tên miền từ nhà cung cấp khác']],
            ['service' => 'email-doanh-nghiep', 'name' => 'Email doanh nghiệp', 'icon' => 'mail', 'price_prefix' => 'Từ', 'price' => '50.000đ', 'price_suffix' => '/tháng',
                'summary' => 'Địa chỉ email theo tên miền công ty.',
                'features' => ['Địa chỉ dạng ten@congty.vn', 'Quản lý tài khoản nhân viên', 'Cấu hình SPF, DKIM, DMARC, hạn chế vào thư rác']],
            ['service' => 'chung-chi-ssl', 'name' => 'SSL cao cấp', 'icon' => 'lock', 'price_prefix' => 'Từ', 'price' => '300.000đ', 'price_suffix' => '/năm',
                'summary' => 'Phù hợp website cần chứng chỉ riêng. Các gói hosting đã có SSL miễn phí.',
                'features' => ['Kết nối bảo mật HTTPS', 'Cài đặt và cấu hình trên website']],
            ['service' => 'sao-luu-du-lieu', 'name' => 'Sao lưu dữ liệu', 'icon' => 'hard-drive', 'price_prefix' => 'Từ', 'price' => '300.000đ', 'price_suffix' => '/tháng',
                'summary' => 'Phù hợp website cần lưu thêm bản dự phòng.',
                'features' => ['Sao lưu mã nguồn và cơ sở dữ liệu', 'Khôi phục dữ liệu khi có sự cố']],
            ['service' => 'hosting-bao-tri-website', 'name' => 'Bảo trì Cơ bản', 'price' => '600.000đ', 'price_suffix' => '/tháng',
                'summary' => 'Phù hợp website ít cập nhật nhưng cần hoạt động ổn định.',
                'features' => ['Sao lưu dữ liệu định kỳ', 'Theo dõi website hoạt động', 'Hỗ trợ xử lý lỗi kỹ thuật', 'Cập nhật nhỏ']],
            ['service' => 'hosting-bao-tri-website', 'name' => 'Bảo trì Tiêu chuẩn', 'price' => '1.200.000đ', 'price_suffix' => '/tháng', 'is_featured' => true, 'badge' => 'Đề xuất',
                'summary' => 'Phù hợp doanh nghiệp có nội dung mới mỗi tháng.',
                'features' => ['Toàn bộ gói Cơ bản', 'Quản trị VPS tốc độ cao', 'Theo dõi Search Console', 'Chỉnh sửa nội dung hàng tháng']],
            ['service' => 'hosting-bao-tri-website', 'name' => 'Bảo trì Toàn diện', 'price' => '2.500.000đ', 'price_suffix' => '/tháng',
                'summary' => 'Phù hợp doanh nghiệp chạy quảng cáo và cần SEO kỹ thuật ổn định.',
                'features' => ['Toàn bộ gói Tiêu chuẩn', 'Tối ưu tốc độ và SEO kỹ thuật', 'Báo cáo hằng tháng', 'Ưu tiên hỗ trợ']],
        ];
    }
}
