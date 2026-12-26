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
        'landing-page' => [],
        'website-doanh-nghiep' => ['Website Doanh nghiệp B2B', 'Website Cao cấp / Hệ thống'],
        'thue-website-tron-goi' => ['Thuê Website trọn gói (WaaS)'],
    ];

    public const FRAMEWORK = ['Giỏ hàng, voucher, đặt hàng COD', 'Làm trong 3 ngày một trang', 'Sửa 2 lần', 'Chưa gồm hosting và tên miền'];

    /** The packages of 10 and 30 pages: sold to teams, most of which sell homes or cars, not goods in a cart. */
    public const TEAM_FEATURES = ['Làm trong 3 ngày một trang', 'Mỗi trang sửa 2 lần', 'Bán hàng thì có sẵn giỏ hàng, voucher, COD', 'Chưa gồm hosting và tên miền'];

    /** One page for one salesperson, everything included. The only plan of the "landing_sale" group. */
    public const SALE_PLAN = [
        'name' => 'Trọn gói cho sale',
        'price' => '1.900.000đ',
        'price_suffix' => 'năm đầu',
        'summary' => 'Giá ưu đãi tới hết 31/01/2027 hoặc khi hết 20 suất, sau đó 3.000.000đ.',
        'features' => ['Một trang theo mẫu có sẵn, làm trong 3 ngày, sửa 2 lần', 'Gồm tên miền và 12 tháng chạy trang', 'Từ năm thứ hai 700.000đ/năm, gồm gia hạn tên miền', 'Bán hết hàng, đổi sang dự án khác: 900.000đ/lần'],
        'cta_label' => 'Giữ giá này',
        'show_in_table' => true,
    ];

    /** What the "Landing Page" row of the shared table sums up, shown one by one on the landing page service. */
    private const LANDING_PLANS = [
        ['name' => 'Theo khung có sẵn', 'price' => '3.000.000đ', 'price_suffix' => '/trang', 'summary' => 'Cần một trang để chạy quảng cáo ngay.',
            'features' => self::FRAMEWORK],
        ['name' => 'Gói 10 trang theo khung', 'group' => 'landing_team', 'price' => '20.000.000đ', 'summary' => 'Chạy nhiều sản phẩm hoặc thử nhiều mẫu quảng cáo.',
            'features' => self::TEAM_FEATURES, 'is_featured' => true, 'badge' => 'Tiết kiệm 10 triệu'],
        ['name' => 'Gói 30 trang theo khung', 'group' => 'landing_team', 'price' => '54.000.000đ', 'summary' => 'Tiết kiệm 36 triệu so với làm lẻ từng trang.',
            'features' => self::TEAM_FEATURES],
        ['name' => 'Thiết kế riêng', 'price_prefix' => 'Từ', 'price' => '3.500.000đ', 'price_suffix' => '/trang', 'summary' => 'Giao diện làm riêng theo thương hiệu và chiến dịch.',
            'features' => ['Thiết kế theo yêu cầu', 'Tối ưu hiển thị đa thiết bị', 'Tích hợp form, tracking']],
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
        $this->linkExtras();
        $this->describeHostingAddons();
        $this->compareGroups();
    }

    /** What the services sold beside hosting include: name => summary, features. */
    private const HOSTING_ADDONS = [
        'Tên miền' => ['Địa chỉ website và email theo tên doanh nghiệp.',
            ['Đăng ký mới và gia hạn', 'Cấu hình DNS cho website và email', 'Hỗ trợ chuyển tên miền từ nhà cung cấp khác']],
        'Email doanh nghiệp' => ['Địa chỉ email theo tên miền công ty.',
            ['Địa chỉ dạng ten@congty.vn', 'Quản lý tài khoản nhân viên', 'Cấu hình SPF, DKIM, DMARC, hạn chế vào thư rác']],
        'SSL cao cấp' => ['Phù hợp website cần chứng chỉ riêng. Các gói hosting đã có SSL miễn phí.',
            ['Kết nối bảo mật HTTPS', 'Cài đặt và cấu hình trên website']],
        'Sao lưu dữ liệu' => ['Phù hợp website cần lưu thêm bản dự phòng.',
            ['Sao lưu mã nguồn và cơ sở dữ liệu', 'Khôi phục dữ liệu khi có sự cố']],
    ];

    /** Fills empty texts only. */
    public function describeHostingAddons(): void
    {
        $plans = PricingPlan::query()->whereIn('name', array_keys(self::HOSTING_ADDONS))
            ->whereRelation('group', 'slug', 'hosting_addon')->get();

        foreach ($plans as $plan) {
            [$summary, $features] = self::HOSTING_ADDONS[$plan->name];
            $plan->update(['summary' => $plan->summary ?: $summary, 'features' => $plan->features ?: $features]);
        }
    }

    /** Extra services sold beside a website => the group whose price page tells more. */
    private const EXTRA_PAGES = [
        'Hosting Website' => 'hosting',
        'Tên miền & Email' => 'hosting_addon',
        'Chăm sóc Website' => 'care',
        'CRM & Phần mềm riêng' => 'software',
    ];

    /** Fills empty links only; a page chosen in the admin stays. */
    public function linkExtras(): void
    {
        $groups = PricingGroup::query()->pluck('id', 'slug');

        foreach (self::EXTRA_PAGES as $name => $slug) {
            PricingPlan::query()->where('pricing_group_id', $groups['addon'] ?? null)->where('name', $name)
                ->whereNull('detail_group_id')->update(['detail_group_id' => $groups[$slug] ?? null]);
        }
    }

    /** What sets the plans of a group apart: [question, answer for each plan in the order of "plans"]. */
    private const COMPARISONS = [
        'website' => [
            'plans' => ['Landing Page', 'Website Doanh nghiệp B2B', 'Website Cao cấp / Hệ thống'],
            'rows' => [
                ['Hợp với', 'Chạy quảng cáo', 'Doanh nghiệp vừa và nhỏ', 'Nghiệp vụ riêng'],
                ['Thiết kế theo yêu cầu', 'Theo gói', 'Có', 'Có'],
                ['Xem tốt trên điện thoại', 'Có', 'Có', 'Có'],
                ['Form nhận khách', 'Có', 'Có', 'Có'],
                ['Chuẩn SEO cơ bản', 'Có', 'Có', 'Có'],
                ['Tính năng nâng cao', null, 'Theo gói', 'Có'],
                ['Nối với phần mềm khác', null, null, 'Có'],
                ['Bảo mật nâng cao', null, null, 'Có'],
                ['Hỗ trợ kỹ thuật', 'Theo hợp đồng', '12 tháng', 'Theo hợp đồng'],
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
        'care' => [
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

    /** Fills the comparison of the groups that have none; one edited in the admin is left alone. */
    public function compareGroups(): void
    {
        foreach (self::COMPARISONS as $slug => ['plans' => $names, 'rows' => $rows]) {
            $group = PricingGroup::query()->where('slug', $slug)->whereNull('comparison')->first();
            $ids = $group?->plans()->whereIn('name', $names)->pluck('id', 'name');
            if (! $ids || $ids->count() !== count($names)) {
                continue;
            }

            $group->update(['comparison' => array_map(fn (array $row): array => [
                'label' => $row[0],
                'values' => array_combine(
                    array_map(fn (string $name): string => PricingGroup::cellKey($ids[$name]), $names),
                    array_slice($row, 1),
                ),
            ], $rows)]);
        }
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
                    $groupId = PricingGroup::query()->where('slug', Arr::pull($plan, 'group'))->value('id');
                    $plans->push(PricingPlan::query()->firstOrCreate(
                        ['name' => $plan['name'], 'pricing_group_id' => $groupId],
                        $plan + ['show_in_table' => $groupId !== null, 'cta_label' => 'Nhận báo giá', 'order' => 100 + $order, 'is_active' => true],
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
            ['group' => 'website', 'name' => 'Landing Page', 'price_prefix' => 'Từ', 'price' => '3.000.000đ', 'price_suffix' => '/trang',
                'summary' => 'Một trang cho một chiến dịch, sản phẩm hoặc sự kiện.',
                'features' => ['Dựng theo khung có sẵn hoặc thiết kế riêng', 'Tối ưu hiển thị đa thiết bị', 'Tích hợp form, tracking', 'Tiết kiệm hơn với gói 10 và 30 trang']],
            ['group' => 'website', 'name' => 'Website Doanh nghiệp B2B', 'price_prefix' => 'Từ', 'price' => '10.000.000đ', 'is_featured' => true, 'badge' => 'Phổ biến nhất',
                'summary' => 'Giới thiệu công ty, sản phẩm và nhận yêu cầu báo giá. Chi phí tăng theo số trang và tính năng.',
                'features' => ['Giao diện chuẩn nhận diện thương hiệu', 'Cấu trúc SEO kỹ thuật và Schema', 'Dễ dàng quản trị', 'Hỗ trợ 12 tháng']],
            ['group' => 'website', 'name' => 'Website Cao cấp / Hệ thống', 'price_prefix' => 'Từ', 'price' => '22.000.000đ',
                'summary' => 'Khi website cần nối phần mềm, API hoặc chạy theo quy trình riêng.',
                'features' => ['Theo yêu cầu riêng', 'Tích hợp phần mềm, API', 'Bảo mật & hiệu năng cao', 'Hỗ trợ lâu dài']],
            ['group' => 'website', 'name' => 'Thuê Website trọn gói (WaaS)', 'price_prefix' => 'Từ', 'price' => '1.500.000đ', 'price_suffix' => '/tháng',
                'summary' => 'Trả theo tháng, không cần đầu tư lớn lúc đầu.',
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
            ['group' => 'addon', 'name' => 'Hosting Website', 'icon' => 'server', 'price_prefix' => 'Từ', 'price' => '1.500.000đ', 'price_suffix' => '/năm',
                'summary' => 'Tốc độ cao, ổn định, bảo mật dữ liệu, sao lưu định kỳ.'],
            ['group' => 'addon', 'name' => 'Tên miền & Email', 'icon' => 'globe', 'price' => 'Theo giá thị trường',
                'summary' => 'Đăng ký tên miền, email doanh nghiệp chuyên nghiệp.'],
            ['group' => 'addon', 'name' => 'Chăm sóc Website', 'icon' => 'shield-check', 'price_prefix' => 'Từ', 'price' => '600.000đ', 'price_suffix' => '/tháng',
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
