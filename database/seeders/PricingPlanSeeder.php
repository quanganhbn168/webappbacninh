<?php

namespace Database\Seeders;

use App\Models\PricingGroup;
use App\Models\PricingPlan;
use App\Models\Service;
use Illuminate\Database\Seeder;
use Illuminate\Support\Arr;

class PricingPlanSeeder extends Seeder
{
    /** Table plans each service page shows from the start. */
    private const SERVICE_PLANS = [
        'landing-page' => ['Landing Page'],
        'website-doanh-nghiep' => ['Website Doanh nghiệp B2B', 'Website Cao cấp / Hệ thống'],
    ];

    /** The landing page offers above the one in the shared table. */
    private const LANDING_PLANS = [
        ['name' => 'Landing cơ bản', 'price' => '6.000.000đ', 'summary' => 'Một trang đích rõ thông tin và form đăng ký.',
            'features' => ['Thiết kế responsive', 'Tối đa 8 section', 'Form lead', 'SEO và chia sẻ cơ bản']],
        ['name' => 'Landing quảng cáo', 'price' => '9.000.000đ', 'summary' => 'Tập trung chuyển đổi và đo lường chiến dịch.',
            'features' => ['Nội dung theo hành trình', 'Tracking và UTM', 'CTA cố định', 'Tối ưu tốc độ'], 'is_featured' => true, 'badge' => 'Được quan tâm'],
    ];

    /**
     * Creates the reference plans once; plans edited in the admin are never overwritten.
     */
    public function run(): void
    {
        $groups = PricingGroup::query()->pluck('id', 'slug');

        foreach ($this->plans() as $order => $plan) {
            $groupId = $groups[Arr::pull($plan, 'group')];

            PricingPlan::query()->firstOrCreate(
                ['pricing_group_id' => $groupId, 'name' => $plan['name']],
                $plan + ['pricing_group_id' => $groupId, 'order' => $order + 1, 'is_active' => true],
            );
        }

        $this->linkServices();
    }

    /** Gives the website and landing services their plans; a service that already has plans is left alone. */
    public function linkServices(): void
    {
        foreach (self::SERVICE_PLANS as $slug => $names) {
            $service = Service::query()->where('slug', $slug)->first();
            if (! $service || $service->pricingPlans()->exists()) {
                continue;
            }

            $plans = PricingPlan::query()->inGroup('website')->whereIn('name', $names)->pluck('id');

            if ($slug === 'landing-page') {
                foreach (self::LANDING_PLANS as $order => $plan) {
                    $plans->push(PricingPlan::query()->firstOrCreate(
                        ['name' => $plan['name'], 'show_in_table' => false],
                        $plan + ['price_prefix' => 'Từ', 'cta_label' => 'Nhận báo giá', 'order' => 100 + $order, 'is_active' => true],
                    )->id);
                }
            }

            $service->pricingPlans()->attach($plans->all());
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function plans(): array
    {
        return [
            ['group' => 'website', 'name' => 'Landing Page', 'price' => '3.500.000 – 5.000.000đ',
                'features' => ['Thiết kế theo yêu cầu', 'Tối ưu hiển thị đa thiết bị', 'Tích hợp form, tracking', 'Bàn giao nhanh']],
            ['group' => 'website', 'name' => 'Website Doanh nghiệp B2B', 'price' => '10.000.000 – 15.000.000đ', 'is_featured' => true, 'badge' => 'Phổ biến nhất',
                'features' => ['Giao diện chuẩn nhận diện thương hiệu', 'Cấu trúc SEO kỹ thuật và Schema', 'Dễ dàng quản trị', 'Hỗ trợ 12 tháng']],
            ['group' => 'website', 'name' => 'Website Cao cấp / Hệ thống', 'price_prefix' => 'Từ', 'price' => '22.000.000đ',
                'features' => ['Theo yêu cầu riêng', 'Tích hợp phần mềm, API', 'Bảo mật & hiệu năng cao', 'Hỗ trợ lâu dài']],
            ['group' => 'website', 'name' => 'Thuê Website trọn gói (WaaS)', 'price' => '1.500.000 – 2.500.000đ', 'price_suffix' => '/tháng',
                'features' => ['Bộ khung chuẩn ngành, triển khai nhanh', 'Đã gồm hạ tầng và vận hành', 'Không tốn chi phí đầu tư ban đầu lớn', 'Hỗ trợ chỉnh sửa nội dung']],
            ['group' => 'software', 'name' => 'CRM & Phần mềm theo yêu cầu', 'price' => 'Liên hệ', 'cta_label' => 'Nhận báo giá',
                'summary' => 'Báo giá theo phạm vi nghiệp vụ',
                'features' => ['Khảo sát quy trình thực tế', 'Phân quyền & quản lý dữ liệu', 'Tích hợp hệ thống theo nhu cầu', 'Bàn giao và đào tạo sử dụng']],
            ['group' => 'hosting', 'name' => 'Hosting Basic', 'price' => '1.500.000đ', 'price_suffix' => '/năm', 'cta_label' => 'Đăng ký ngay',
                'summary' => 'Phù hợp landing page, website nhỏ',
                'features' => ['Dung lượng 5GB SSD', 'Băng thông không giới hạn', 'SSL miễn phí', 'Backup định kỳ']],
            ['group' => 'hosting', 'name' => 'Hosting Business', 'price' => '2.500.000đ', 'price_suffix' => '/năm', 'cta_label' => 'Đăng ký ngay', 'is_featured' => true, 'badge' => 'Phổ biến nhất',
                'summary' => 'Phù hợp website doanh nghiệp',
                'features' => ['Dung lượng 15GB SSD', 'Băng thông không giới hạn', 'SSL miễn phí', 'Email doanh nghiệp (5 tài khoản)', 'Backup hằng ngày']],
            ['group' => 'hosting', 'name' => 'Hosting Pro', 'price' => '4.500.000đ', 'price_suffix' => '/năm', 'cta_label' => 'Đăng ký ngay',
                'summary' => 'Phù hợp website lớn, traffic cao',
                'features' => ['Dung lượng 30GB SSD', 'Băng thông không giới hạn', 'SSL miễn phí', 'Email doanh nghiệp (10 tài khoản)', 'Backup nhiều phiên bản']],
            ['group' => 'care', 'name' => 'Bảo trì Cơ bản', 'price' => '600.000đ', 'price_suffix' => '/tháng',
                'summary' => 'Phù hợp website ít cập nhật nhưng cần hoạt động ổn định.',
                'features' => ['Sao lưu dữ liệu định kỳ', 'Theo dõi website hoạt động', 'Hỗ trợ xử lý lỗi kỹ thuật', 'Cập nhật nhỏ']],
            ['group' => 'care', 'name' => 'Bảo trì Tiêu chuẩn', 'price' => '1.200.000đ', 'price_suffix' => '/tháng', 'is_featured' => true, 'badge' => 'Đề xuất',
                'summary' => 'Phù hợp doanh nghiệp có nội dung mới mỗi tháng.',
                'features' => ['Toàn bộ gói Cơ bản', 'Quản trị VPS tốc độ cao', 'Theo dõi Search Console', 'Chỉnh sửa nội dung hàng tháng']],
            ['group' => 'care', 'name' => 'Bảo trì Toàn diện', 'price' => '2.500.000đ', 'price_suffix' => '/tháng',
                'summary' => 'Phù hợp doanh nghiệp chạy quảng cáo và cần SEO kỹ thuật ổn định.',
                'features' => ['Toàn bộ gói Tiêu chuẩn', 'Tối ưu tốc độ và SEO kỹ thuật', 'Báo cáo hằng tháng', 'Ưu tiên hỗ trợ']],
            ['group' => 'addon', 'name' => 'Hosting Website', 'icon' => 'server', 'price_prefix' => 'Từ', 'price' => '500.000đ', 'price_suffix' => '/năm',
                'summary' => 'Tốc độ cao, ổn định, bảo mật dữ liệu, sao lưu định kỳ.'],
            ['group' => 'addon', 'name' => 'Tên miền & Email', 'icon' => 'globe', 'price_prefix' => 'Từ', 'price' => '350.000đ', 'price_suffix' => '/năm',
                'summary' => 'Đăng ký tên miền, email doanh nghiệp chuyên nghiệp.'],
            ['group' => 'addon', 'name' => 'Chăm sóc Website', 'icon' => 'shield-check', 'price_prefix' => 'Từ', 'price' => '500.000đ', 'price_suffix' => '/tháng',
                'summary' => 'Cập nhật nội dung, backup, kiểm tra bảo mật định kỳ.'],
            ['group' => 'hosting_addon', 'name' => 'Tên miền', 'icon' => 'globe', 'price' => 'Theo giá thị trường'],
            ['group' => 'hosting_addon', 'name' => 'Email doanh nghiệp', 'icon' => 'mail', 'price_prefix' => 'Từ', 'price' => '50.000đ', 'price_suffix' => '/tháng'],
            ['group' => 'hosting_addon', 'name' => 'SSL cao cấp', 'icon' => 'lock', 'price_prefix' => 'Từ', 'price' => '300.000đ', 'price_suffix' => '/năm'],
            ['group' => 'hosting_addon', 'name' => 'Sao lưu dữ liệu', 'icon' => 'hard-drive', 'price_prefix' => 'Từ', 'price' => '300.000đ', 'price_suffix' => '/tháng'],
            ['group' => 'addon', 'name' => 'CRM & Phần mềm riêng', 'icon' => 'chart-column', 'price' => 'Liên hệ báo giá',
                'summary' => 'Tư vấn và phát triển theo yêu cầu doanh nghiệp.'],
        ];
    }
}
