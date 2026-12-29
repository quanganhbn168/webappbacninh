<?php

namespace Database\Seeders;

use App\Domain\Media\Actions\ImportLocalImage;
use App\Enums\LandingTemplate;
use App\Models\Template;
use App\Models\TemplateCategory;
use App\Models\ThemeFeature;
use Illuminate\Database\Seeder;
use Illuminate\Support\Arr;

class TemplateSeeder extends Seeder
{
    private const FEATURES = [
        'multilang' => 'Đa ngôn ngữ',
        'ecommerce' => 'Giỏ hàng - đặt hàng',
        'booking' => 'Đặt lịch - booking',
        'lead' => 'Form thu lead',
    ];

    /** Landing pages that run on the landing app; "key" is their address there and names their pictures. */
    public const RUNNING_LANDINGS = [
        [
            'key' => 'bds01', 'code' => 'WABN-LP03', 'slug' => 'landing-can-ho-khu-do-thi', 'order' => 14,
            'name' => 'Căn hộ, khu đô thị', 'industry' => ['bat-dong-san', 'Bất động sản'],
            'description' => 'Bảng giá từng căn, mặt bằng, khách tự tính tiền góp.',
            'pages' => ['Bảng giá từng căn', 'Mặt bằng', 'Bảng tính trả góp', 'Form để lại số'],
        ],
        [
            'key' => 'bds02', 'code' => 'WABN-LP04', 'slug' => 'landing-biet-thu-lien-ke', 'order' => 15,
            'name' => 'Biệt thự, nhà liền kề', 'industry' => ['bat-dong-san', 'Bất động sản'],
            'description' => 'Dẫn bằng ảnh lớn, chưa có bảng giá thì trang vẫn đủ ý.',
            'pages' => ['Ảnh lớn đầu trang', 'Giới thiệu dự án', 'Form để lại số'],
        ],
        [
            'key' => 'xe01', 'code' => 'WABN-LP05', 'slug' => 'landing-o-to-dang-ky-lai-thu', 'order' => 16,
            'name' => 'Ô tô, đăng ký lái thử', 'industry' => ['o-to', 'Ô tô'],
            'description' => 'Đổi màu xe, xem giá lăn bánh ở tỉnh mình, hẹn lái thử.',
            'pages' => ['Chọn màu xe', 'Giá lăn bánh theo tỉnh', 'Hẹn lái thử'],
        ],
        [
            'key' => 'qua01', 'code' => 'WABN-LP06', 'slug' => 'landing-gio-qua-tet', 'order' => 17,
            'name' => 'Giỏ quà Tết', 'industry' => ['qua-tang', 'Quà tặng, giỏ quà'],
            'description' => 'Khách kéo ngân sách, trang hiện giỏ vừa tiền và từng món trong giỏ.',
            'pages' => ['Chọn giỏ theo ngân sách', 'Món trong giỏ', 'Lịch đặt trước Tết', 'Giá theo số lượng', 'Form để lại số'],
        ],
        [
            'key' => 'qua02', 'code' => 'WABN-LP07', 'slug' => 'landing-qua-tet-doanh-nghiep', 'order' => 18,
            'name' => 'Hộp quà Tết doanh nghiệp', 'industry' => ['qua-tang', 'Quà tặng, giỏ quà'],
            'description' => 'Gõ tên công ty là thấy ép kim lên hộp, tính giá theo số lượng.',
            'pages' => ['Thử tên công ty lên hộp', 'Các mẫu hộp', 'Tính giá theo số lượng', 'Tiến độ', 'Form để lại số'],
        ],
        [
            'key' => 'hop01', 'code' => 'WABN-LP08', 'slug' => 'landing-xuong-hop-cung', 'order' => 19,
            'name' => 'Xưởng hộp cứng cao cấp', 'industry' => ['bao-bi', 'Hộp, bao bì'],
            'description' => 'Hộp tách từng lớp khi cuộn trang, khách lập phiếu đặt hộp có giá tham khảo.',
            'pages' => ['Kiểu hộp', 'Gia công bề mặt', 'Phiếu đặt hộp', 'Xưởng sản xuất', 'Tiến độ', 'Form để lại số'],
        ],
    ];

    /**
     * Creates the sample templates once; templates edited in the admin are never overwritten.
     */
    public function run(ImportLocalImage $images): void
    {
        $this->create([...$this->templates(), ...$this->landingSamples(), ...$this->runningLandings()], $images);
    }

    /** Only the designs of RUNNING_LANDINGS, for a site that is already in use. */
    public function addRunningLandings(ImportLocalImage $images): void
    {
        $this->create($this->runningLandings(), $images);
    }

    /** @param  array<int, array<string, mixed>>  $rows */
    private function create(array $rows, ImportLocalImage $images): void
    {
        foreach (self::FEATURES as $slug => $name) {
            ThemeFeature::query()->firstOrCreate(['slug' => $slug], ['name' => $name]);
        }

        $drafts = require database_path('data/industry-pages.php');

        foreach ($rows as $row) {
            if (Template::query()->where('slug', $row['slug'])->exists()) {
                continue;
            }

            [$industrySlug, $industryName] = $row['industry'];
            $draft = $drafts[$industrySlug] ?? [];
            $category = TemplateCategory::query()->firstOrCreate(['slug' => $industrySlug], ['name' => $industryName] + ($draft === [] ? [] : array_merge($draft, ['faqs' => json_decode($draft['faqs'], true)])));

            // Only a design somebody can look at has a picture; the others get the cover <x-theme-picture> draws.
            $template = Template::query()->create(Arr::except($row, ['industry', 'image', 'gallery', 'features']) + [
                'template_category_id' => $category->id,
                'image_id' => $images->execute($row['image'] ?? null, $row['name'])?->id,
                'gallery' => array_values(array_filter(array_map(fn (string $file): ?int => $images->execute($file, $row['name'])?->id, $row['gallery'] ?? []))),
                'is_active' => true,
            ]);
            $template->features()->sync(ThemeFeature::query()->whereIn('slug', $row['features'])->pluck('id'));
        }
    }

    /** @return array<int, array<string, mixed>> */
    private function runningLandings(): array
    {
        return array_map(function (array $landing): array {
            $picture = 'images/landing-mau/'.$landing['key'];

            return Arr::except($landing, 'key') + [
                'type' => 'landing-page',
                'year' => 2026,
                'image' => $picture.'-may-tinh.webp',
                // The upright one is what a landing page shows as a phone.
                'gallery' => [$picture.'-may-tinh.webp', $picture.'-dien-thoai.webp'],
                'features' => ['lead'],
                'tags' => ['Landing page', 'Chạy quảng cáo'],
                'included_features' => ['Hiển thị tốt trên điện thoại', 'Form thu thông tin khách hàng', 'Nút gọi và Zalo', 'Báo khách mới về Telegram'],
                'demo_url' => 'https://'.$landing['key'].'.landingpage.webappbacninh.vn',
            ];
        }, self::RUNNING_LANDINGS);
    }

    /**
     * Sample pages that run on our own landing layouts: the page itself is the demo.
     *
     * @return array<int, array<string, mixed>>
     */
    private function landingSamples(): array
    {
        $sample = function (LandingTemplate $layout, string $code, string $slug, int $order, string $name, string $description, array $pages): array {
            $defaults = $layout->sample();

            return [
                'code' => $code,
                'slug' => $slug,
                'name' => $name,
                'type' => 'landing-page',
                'industry' => ['dien-gia-dung', 'Điện gia dụng'],
                'description' => $description,
                'year' => 2026,
                'order' => $order,
                'image' => 'landing/'.$layout->value.'/preview.webp',
                'features' => ['lead'],
                'tags' => ['Landing page', 'Chạy quảng cáo'],
                'pages' => $pages,
                'included_features' => ['Hiển thị tốt trên điện thoại', 'Form thu thông tin khách hàng', 'Nút gọi và liên hệ', 'Gắn mã đo lường quảng cáo'],
                'demo_layout' => $layout->value,
                'demo' => ['price' => $defaults['price'], 'compare_price' => $defaults['compare_price'], 'content' => $layout->defaults()],
            ];
        };

        return [
            $sample(LandingTemplate::Purehome, 'WABN-LP01', 'landing-purehome-may-loc-khong-khi', 12, 'PureHome - Landing page bán sản phẩm gia dụng',
                'Trang đích một sản phẩm, tông xanh nhẹ: giới thiệu ưu điểm, đánh giá, ưu đãi và form để lại số điện thoại.',
                ['Đầu trang kèm giá', 'Ưu điểm sản phẩm', 'Công nghệ', 'Đánh giá khách hàng', 'Ưu đãi', 'Câu hỏi thường gặp']),
            $sample(LandingTemplate::Freshair, 'WABN-LP02', 'landing-freshair-may-loc-khong-khi', 13, 'FreshAir - Landing page bán hàng có thư viện ảnh',
                'Trang đích bán hàng với thư viện ảnh, thông số, quà tặng, voucher, giỏ hàng và form tư vấn.',
                ['Khối mua hàng', 'Thư viện ảnh', 'Thông số kỹ thuật', 'Quà tặng và voucher', 'Đánh giá khách hàng', 'Câu hỏi thường gặp']),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function templates(): array
    {
        return
        [
            [
                'code' => 'WABN-013',
                'slug' => 's-star-may-nen-khi',
                'name' => 'S-STAR - Máy nén khí công nghiệp',
                'type' => 'doanh-nghiep',
                'industry' => ['may-moc-thiet-bi', 'Máy móc - thiết bị'],
                'description' => 'Website doanh nghiệp cung cấp thiết bị công nghiệp: sản phẩm, dịch vụ, giải pháp ngành, tin kỹ thuật và form báo giá.',
                'badge' => 'Mới',
                'demo_url' => 'https://s-star.webappbacninh.vn/',
                'year' => 2026,
                'is_featured' => true,
                'order' => 0,
                'image' => 'images/showcase/s-star.webp',
                'features' => [],
            ],
            [
                'code' => 'WABN-001',
                'slug' => 'corporate-pro-doanh-nghiep-san-xuat',
                'name' => 'Corporate Pro - Doanh nghiệp sản xuất',
                'type' => 'doanh-nghiep',
                'industry' => [
                    'san-xuat',
                    'Sản xuất',
                ],
                'price' => 12000000,
                'year' => 2026,
                'description' => 'Giao diện chắc chắn, phù hợp công ty sản xuất, cơ khí, linh kiện và doanh nghiệp trong khu công nghiệp.',
                'badge' => 'Nổi bật',
                'duration' => '12 - 18 ngày',
                'is_featured' => true,
                'order' => 0,
                'features' => [
                    'multilang',
                    'lead',
                ],
                'tags' => [
                    'Hồ sơ năng lực',
                    'Sản phẩm',
                    'Đa ngôn ngữ',
                ],
                'audiences' => [
                    'Doanh nghiệp hoạt động trong lĩnh vực sản xuất',
                    'Đơn vị cần website rõ dịch vụ, dễ nhận khách và dễ quản trị',
                    'Doanh nghiệp muốn có nền tảng để tiếp tục làm SEO và nội dung',
                ],
                'pages' => [
                    'Trang chủ',
                    'Giới thiệu',
                    'Dịch vụ / Sản phẩm',
                    'Dự án / Thư viện',
                    'Tin tức / Kiến thức',
                    'Liên hệ',
                ],
                'included_features' => [
                    'Giao diện responsive cho máy tính, tablet và điện thoại',
                    'Trang quản trị nội dung dễ cập nhật',
                    'Form liên hệ và nút gọi / Zalo nổi',
                    'SEO kỹ thuật nền tảng, sitemap và meta cơ bản',
                    'Tối ưu ảnh, cấu trúc heading và tốc độ tải trang',
                    'Hướng dẫn quản trị và bảo hành sau bàn giao',
                    'Cấu trúc đa ngôn ngữ theo phạm vi thống nhất',
                ],
                'customizations' => [
                    'Thay logo và bộ màu thương hiệu',
                    'Thay toàn bộ hình ảnh, nội dung và thông tin liên hệ',
                    'Điều chỉnh bố cục trang chủ theo ngành',
                    'Thêm hoặc bớt trang nội dung',
                    'Bổ sung form, Zalo OA, tracking hoặc tích hợp theo yêu cầu',
                ],
            ],
            [
                'code' => 'WABN-002',
                'slug' => 'commerce-plus-website-ban-hang',
                'name' => 'Commerce Plus - Website bán hàng',
                'type' => 'ban-hang',
                'industry' => [
                    'thuong-mai',
                    'Thương mại',
                ],
                'price' => 18000000,
                'year' => 2026,
                'description' => 'Trình bày sản phẩm rõ, có danh mục, giỏ hàng, đặt hàng và kết nối các kênh tư vấn.',
                'badge' => 'Bán chạy',
                'duration' => '18 - 28 ngày',
                'is_featured' => true,
                'order' => 1,
                'features' => [
                    'ecommerce',
                    'lead',
                ],
                'tags' => [
                    'Giỏ hàng',
                    'Đặt hàng',
                    'Danh mục',
                ],
                'audiences' => [
                    'Doanh nghiệp hoạt động trong lĩnh vực thương mại',
                    'Đơn vị cần website rõ dịch vụ, dễ nhận khách và dễ quản trị',
                    'Doanh nghiệp muốn có nền tảng để tiếp tục làm SEO và nội dung',
                ],
                'pages' => [
                    'Trang chủ',
                    'Danh mục sản phẩm',
                    'Chi tiết sản phẩm',
                    'Giỏ hàng',
                    'Đặt hàng',
                    'Tin tức',
                    'Liên hệ',
                ],
                'included_features' => [
                    'Giao diện responsive cho máy tính, tablet và điện thoại',
                    'Trang quản trị nội dung dễ cập nhật',
                    'Form liên hệ và nút gọi / Zalo nổi',
                    'SEO kỹ thuật nền tảng, sitemap và meta cơ bản',
                    'Tối ưu ảnh, cấu trúc heading và tốc độ tải trang',
                    'Hướng dẫn quản trị và bảo hành sau bàn giao',
                    'Giỏ hàng, đặt hàng và quản lý đơn cơ bản',
                ],
                'customizations' => [
                    'Thay logo và bộ màu thương hiệu',
                    'Thay toàn bộ hình ảnh, nội dung và thông tin liên hệ',
                    'Điều chỉnh bố cục trang chủ theo ngành',
                    'Thêm hoặc bớt trang nội dung',
                    'Bổ sung form, Zalo OA, tracking hoặc tích hợp theo yêu cầu',
                ],
            ],
            [
                'code' => 'WABN-003',
                'slug' => 'tour-explorer-du-lich-va-tour',
                'name' => 'Tour Explorer - Du lịch và tour',
                'type' => 'doanh-nghiep',
                'industry' => [
                    'du-lich',
                    'Du lịch',
                ],
                'price' => 15000000,
                'year' => 2026,
                'description' => 'Phù hợp công ty lữ hành, tour nội địa, điểm đến và dịch vụ đặt lịch tư vấn.',
                'badge' => 'Mới',
                'duration' => '15 - 22 ngày',
                'is_featured' => true,
                'order' => 2,
                'features' => [
                    'booking',
                    'lead',
                    'multilang',
                ],
                'tags' => [
                    'Tour',
                    'Booking',
                    'Bản đồ',
                ],
                'audiences' => [
                    'Doanh nghiệp hoạt động trong lĩnh vực du lịch',
                    'Đơn vị cần website rõ dịch vụ, dễ nhận khách và dễ quản trị',
                    'Doanh nghiệp muốn có nền tảng để tiếp tục làm SEO và nội dung',
                ],
                'pages' => [
                    'Trang chủ',
                    'Giới thiệu',
                    'Dịch vụ / Sản phẩm',
                    'Dự án / Thư viện',
                    'Tin tức / Kiến thức',
                    'Liên hệ',
                ],
                'included_features' => [
                    'Giao diện responsive cho máy tính, tablet và điện thoại',
                    'Trang quản trị nội dung dễ cập nhật',
                    'Form liên hệ và nút gọi / Zalo nổi',
                    'SEO kỹ thuật nền tảng, sitemap và meta cơ bản',
                    'Tối ưu ảnh, cấu trúc heading và tốc độ tải trang',
                    'Hướng dẫn quản trị và bảo hành sau bàn giao',
                    'Cấu trúc đa ngôn ngữ theo phạm vi thống nhất',
                    'Form đặt lịch / booking theo nhu cầu',
                ],
                'customizations' => [
                    'Thay logo và bộ màu thương hiệu',
                    'Thay toàn bộ hình ảnh, nội dung và thông tin liên hệ',
                    'Điều chỉnh bố cục trang chủ theo ngành',
                    'Thêm hoặc bớt trang nội dung',
                    'Bổ sung form, Zalo OA, tracking hoặc tích hợp theo yêu cầu',
                ],
            ],
            [
                'code' => 'WABN-004',
                'slug' => 'edu-center-trung-tam-giao-duc',
                'name' => 'Edu Center - Trung tâm giáo dục',
                'type' => 'dich-vu',
                'industry' => [
                    'giao-duc',
                    'Giáo dục',
                ],
                'price' => 13000000,
                'year' => 2026,
                'description' => 'Giới thiệu khóa học, giáo viên, lịch khai giảng và form đăng ký tư vấn.',
                'badge' => '',
                'duration' => '12 - 18 ngày',
                'is_featured' => true,
                'order' => 3,
                'features' => [
                    'lead',
                ],
                'tags' => [
                    'Khóa học',
                    'Tuyển sinh',
                    'Form lead',
                ],
                'audiences' => [
                    'Doanh nghiệp hoạt động trong lĩnh vực giáo dục',
                    'Đơn vị cần website rõ dịch vụ, dễ nhận khách và dễ quản trị',
                    'Doanh nghiệp muốn có nền tảng để tiếp tục làm SEO và nội dung',
                ],
                'pages' => [
                    'Trang chủ',
                    'Giới thiệu',
                    'Dịch vụ / Sản phẩm',
                    'Dự án / Thư viện',
                    'Tin tức / Kiến thức',
                    'Liên hệ',
                ],
                'included_features' => [
                    'Giao diện responsive cho máy tính, tablet và điện thoại',
                    'Trang quản trị nội dung dễ cập nhật',
                    'Form liên hệ và nút gọi / Zalo nổi',
                    'SEO kỹ thuật nền tảng, sitemap và meta cơ bản',
                    'Tối ưu ảnh, cấu trúc heading và tốc độ tải trang',
                    'Hướng dẫn quản trị và bảo hành sau bàn giao',
                ],
                'customizations' => [
                    'Thay logo và bộ màu thương hiệu',
                    'Thay toàn bộ hình ảnh, nội dung và thông tin liên hệ',
                    'Điều chỉnh bố cục trang chủ theo ngành',
                    'Thêm hoặc bớt trang nội dung',
                    'Bổ sung form, Zalo OA, tracking hoặc tích hợp theo yêu cầu',
                ],
            ],
            [
                'code' => 'WABN-005',
                'slug' => 'lead-conversion-landing-page-dich-vu',
                'name' => 'Lead Conversion - Landing page dịch vụ',
                'type' => 'landing-page',
                'industry' => [
                    'thuong-mai',
                    'Dịch vụ',
                ],
                'price' => 6500000,
                'year' => 2026,
                'description' => 'Landing page tập trung chuyển đổi cho quảng cáo, chiến dịch và dịch vụ cần thu lead.',
                'badge' => 'Bán chạy',
                'duration' => '5 - 8 ngày',
                'is_featured' => true,
                'order' => 4,
                'features' => [
                    'lead',
                ],
                'tags' => [
                    'CTA mạnh',
                    'Form lead',
                    'Tracking',
                ],
                'audiences' => [
                    'Doanh nghiệp hoạt động trong lĩnh vực dịch vụ',
                    'Đơn vị cần website rõ dịch vụ, dễ nhận khách và dễ quản trị',
                    'Doanh nghiệp muốn có nền tảng để tiếp tục làm SEO và nội dung',
                ],
                'pages' => [
                    'Hero bán hàng',
                    'Vấn đề & giải pháp',
                    'Lợi ích',
                    'Bảng giá / ưu đãi',
                    'FAQ',
                    'Form nhận tư vấn',
                ],
                'included_features' => [
                    'Giao diện responsive cho máy tính, tablet và điện thoại',
                    'Trang quản trị nội dung dễ cập nhật',
                    'Form liên hệ và nút gọi / Zalo nổi',
                    'SEO kỹ thuật nền tảng, sitemap và meta cơ bản',
                    'Tối ưu ảnh, cấu trúc heading và tốc độ tải trang',
                    'Hướng dẫn quản trị và bảo hành sau bàn giao',
                ],
                'customizations' => [
                    'Thay logo và bộ màu thương hiệu',
                    'Thay toàn bộ hình ảnh, nội dung và thông tin liên hệ',
                    'Điều chỉnh bố cục trang chủ theo ngành',
                    'Thêm hoặc bớt trang nội dung',
                    'Bổ sung form, Zalo OA, tracking hoặc tích hợp theo yêu cầu',
                ],
            ],
            [
                'code' => 'WABN-006',
                'slug' => 'interior-studio-noi-that-xay-dung',
                'name' => 'Interior Studio - Nội thất và xây dựng',
                'type' => 'doanh-nghiep',
                'industry' => [
                    'noi-that',
                    'Nội thất - xây dựng',
                ],
                'price' => 14500000,
                'year' => 2025,
                'description' => 'Bố cục nhiều hình ảnh, phù hợp showroom, nội thất, kiến trúc và công ty xây dựng.',
                'badge' => '',
                'duration' => '14 - 20 ngày',
                'is_featured' => true,
                'order' => 5,
                'features' => [
                    'lead',
                ],
                'tags' => [
                    'Dự án',
                    'Thư viện ảnh',
                    'Báo giá',
                ],
                'audiences' => [
                    'Doanh nghiệp hoạt động trong lĩnh vực nội thất - xây dựng',
                    'Đơn vị cần website rõ dịch vụ, dễ nhận khách và dễ quản trị',
                    'Doanh nghiệp muốn có nền tảng để tiếp tục làm SEO và nội dung',
                ],
                'pages' => [
                    'Trang chủ',
                    'Giới thiệu',
                    'Dịch vụ / Sản phẩm',
                    'Dự án / Thư viện',
                    'Tin tức / Kiến thức',
                    'Liên hệ',
                ],
                'included_features' => [
                    'Giao diện responsive cho máy tính, tablet và điện thoại',
                    'Trang quản trị nội dung dễ cập nhật',
                    'Form liên hệ và nút gọi / Zalo nổi',
                    'SEO kỹ thuật nền tảng, sitemap và meta cơ bản',
                    'Tối ưu ảnh, cấu trúc heading và tốc độ tải trang',
                    'Hướng dẫn quản trị và bảo hành sau bàn giao',
                ],
                'customizations' => [
                    'Thay logo và bộ màu thương hiệu',
                    'Thay toàn bộ hình ảnh, nội dung và thông tin liên hệ',
                    'Điều chỉnh bố cục trang chủ theo ngành',
                    'Thêm hoặc bớt trang nội dung',
                    'Bổ sung form, Zalo OA, tracking hoặc tích hợp theo yêu cầu',
                ],
            ],
            [
                'code' => 'WABN-007',
                'slug' => 'food-house-nha-hang-am-thuc',
                'name' => 'Food House - Nhà hàng và ẩm thực',
                'type' => 'dich-vu',
                'industry' => [
                    'nha-hang',
                    'Nhà hàng - ẩm thực',
                ],
                'price' => 9800000,
                'year' => 2025,
                'description' => 'Giới thiệu thực đơn, không gian, ưu đãi và nút gọi hoặc đặt bàn nhanh.',
                'badge' => '',
                'duration' => '10 - 15 ngày',
                'is_featured' => true,
                'order' => 6,
                'features' => [
                    'booking',
                    'lead',
                ],
                'tags' => [
                    'Menu',
                    'Đặt bàn',
                    'Ưu đãi',
                ],
                'audiences' => [
                    'Doanh nghiệp hoạt động trong lĩnh vực nhà hàng - ẩm thực',
                    'Đơn vị cần website rõ dịch vụ, dễ nhận khách và dễ quản trị',
                    'Doanh nghiệp muốn có nền tảng để tiếp tục làm SEO và nội dung',
                ],
                'pages' => [
                    'Trang chủ',
                    'Giới thiệu',
                    'Dịch vụ / Sản phẩm',
                    'Dự án / Thư viện',
                    'Tin tức / Kiến thức',
                    'Liên hệ',
                ],
                'included_features' => [
                    'Giao diện responsive cho máy tính, tablet và điện thoại',
                    'Trang quản trị nội dung dễ cập nhật',
                    'Form liên hệ và nút gọi / Zalo nổi',
                    'SEO kỹ thuật nền tảng, sitemap và meta cơ bản',
                    'Tối ưu ảnh, cấu trúc heading và tốc độ tải trang',
                    'Hướng dẫn quản trị và bảo hành sau bàn giao',
                    'Form đặt lịch / booking theo nhu cầu',
                ],
                'customizations' => [
                    'Thay logo và bộ màu thương hiệu',
                    'Thay toàn bộ hình ảnh, nội dung và thông tin liên hệ',
                    'Điều chỉnh bố cục trang chủ theo ngành',
                    'Thêm hoặc bớt trang nội dung',
                    'Bổ sung form, Zalo OA, tracking hoặc tích hợp theo yêu cầu',
                ],
            ],
            [
                'code' => 'WABN-008',
                'slug' => 'beauty-booking-spa-lam-dep',
                'name' => 'Beauty Booking - Spa và làm đẹp',
                'type' => 'dich-vu',
                'industry' => [
                    'spa',
                    'Spa - làm đẹp',
                ],
                'price' => 11800000,
                'year' => 2026,
                'description' => 'Giao diện nhẹ nhàng, có danh mục dịch vụ, bảng giá và đặt lịch chăm sóc.',
                'badge' => 'Mới',
                'duration' => '12 - 18 ngày',
                'is_featured' => true,
                'order' => 7,
                'features' => [
                    'booking',
                    'lead',
                ],
                'tags' => [
                    'Đặt lịch',
                    'Dịch vụ',
                    'Khuyến mại',
                ],
                'audiences' => [
                    'Doanh nghiệp hoạt động trong lĩnh vực spa - làm đẹp',
                    'Đơn vị cần website rõ dịch vụ, dễ nhận khách và dễ quản trị',
                    'Doanh nghiệp muốn có nền tảng để tiếp tục làm SEO và nội dung',
                ],
                'pages' => [
                    'Trang chủ',
                    'Giới thiệu',
                    'Dịch vụ / Sản phẩm',
                    'Dự án / Thư viện',
                    'Tin tức / Kiến thức',
                    'Liên hệ',
                ],
                'included_features' => [
                    'Giao diện responsive cho máy tính, tablet và điện thoại',
                    'Trang quản trị nội dung dễ cập nhật',
                    'Form liên hệ và nút gọi / Zalo nổi',
                    'SEO kỹ thuật nền tảng, sitemap và meta cơ bản',
                    'Tối ưu ảnh, cấu trúc heading và tốc độ tải trang',
                    'Hướng dẫn quản trị và bảo hành sau bàn giao',
                    'Form đặt lịch / booking theo nhu cầu',
                ],
                'customizations' => [
                    'Thay logo và bộ màu thương hiệu',
                    'Thay toàn bộ hình ảnh, nội dung và thông tin liên hệ',
                    'Điều chỉnh bố cục trang chủ theo ngành',
                    'Thêm hoặc bớt trang nội dung',
                    'Bổ sung form, Zalo OA, tracking hoặc tích hợp theo yêu cầu',
                ],
            ],
            [
                'code' => 'WABN-009',
                'slug' => 'tech-service-thiet-bi-ky-thuat',
                'name' => 'Tech Service - Thiết bị và kỹ thuật',
                'type' => 'doanh-nghiep',
                'industry' => [
                    'may-moc-thiet-bi',
                    'Máy móc - thiết bị',
                ],
                'price' => 12500000,
                'year' => 2025,
                'description' => 'Phù hợp doanh nghiệp cung cấp thiết bị, bảo trì, lắp đặt và dịch vụ kỹ thuật.',
                'badge' => '',
                'duration' => '12 - 18 ngày',
                'is_featured' => true,
                'order' => 8,
                'features' => [
                    'lead',
                ],
                'tags' => [
                    'Thiết bị',
                    'Dịch vụ',
                    'Bảo hành',
                ],
                'audiences' => [
                    'Doanh nghiệp hoạt động trong lĩnh vực thiết bị - kỹ thuật',
                    'Đơn vị cần website rõ dịch vụ, dễ nhận khách và dễ quản trị',
                    'Doanh nghiệp muốn có nền tảng để tiếp tục làm SEO và nội dung',
                ],
                'pages' => [
                    'Trang chủ',
                    'Giới thiệu',
                    'Dịch vụ / Sản phẩm',
                    'Dự án / Thư viện',
                    'Tin tức / Kiến thức',
                    'Liên hệ',
                ],
                'included_features' => [
                    'Giao diện responsive cho máy tính, tablet và điện thoại',
                    'Trang quản trị nội dung dễ cập nhật',
                    'Form liên hệ và nút gọi / Zalo nổi',
                    'SEO kỹ thuật nền tảng, sitemap và meta cơ bản',
                    'Tối ưu ảnh, cấu trúc heading và tốc độ tải trang',
                    'Hướng dẫn quản trị và bảo hành sau bàn giao',
                ],
                'customizations' => [
                    'Thay logo và bộ màu thương hiệu',
                    'Thay toàn bộ hình ảnh, nội dung và thông tin liên hệ',
                    'Điều chỉnh bố cục trang chủ theo ngành',
                    'Thêm hoặc bớt trang nội dung',
                    'Bổ sung form, Zalo OA, tracking hoặc tích hợp theo yêu cầu',
                ],
            ],
            [
                'code' => 'WABN-010',
                'slug' => 'export-business-doanh-nghiep-da-ngon-ngu',
                'name' => 'Export Business - Doanh nghiệp đa ngôn ngữ',
                'type' => 'doanh-nghiep',
                'industry' => [
                    'san-xuat',
                    'Sản xuất',
                ],
                'price' => 22000000,
                'year' => 2026,
                'description' => 'Dành cho doanh nghiệp cần tiếng Việt, Anh, Trung và cấu trúc sản phẩm xuất khẩu.',
                'badge' => 'Cao cấp',
                'duration' => '22 - 32 ngày',
                'is_featured' => true,
                'order' => 9,
                'features' => [
                    'multilang',
                    'lead',
                ],
                'tags' => [
                    '3 ngôn ngữ',
                    'Catalog',
                    'SEO',
                ],
                'audiences' => [
                    'Doanh nghiệp hoạt động trong lĩnh vực sản xuất',
                    'Đơn vị cần website rõ dịch vụ, dễ nhận khách và dễ quản trị',
                    'Doanh nghiệp muốn có nền tảng để tiếp tục làm SEO và nội dung',
                ],
                'pages' => [
                    'Trang chủ',
                    'Giới thiệu',
                    'Dịch vụ / Sản phẩm',
                    'Dự án / Thư viện',
                    'Tin tức / Kiến thức',
                    'Liên hệ',
                ],
                'included_features' => [
                    'Giao diện responsive cho máy tính, tablet và điện thoại',
                    'Trang quản trị nội dung dễ cập nhật',
                    'Form liên hệ và nút gọi / Zalo nổi',
                    'SEO kỹ thuật nền tảng, sitemap và meta cơ bản',
                    'Tối ưu ảnh, cấu trúc heading và tốc độ tải trang',
                    'Hướng dẫn quản trị và bảo hành sau bàn giao',
                    'Cấu trúc đa ngôn ngữ theo phạm vi thống nhất',
                ],
                'customizations' => [
                    'Thay logo và bộ màu thương hiệu',
                    'Thay toàn bộ hình ảnh, nội dung và thông tin liên hệ',
                    'Điều chỉnh bố cục trang chủ theo ngành',
                    'Thêm hoặc bớt trang nội dung',
                    'Bổ sung form, Zalo OA, tracking hoặc tích hợp theo yêu cầu',
                ],
            ],
            [
                'code' => 'WABN-011',
                'slug' => 'product-launch-landing-page-san-pham',
                'name' => 'Product Launch - Landing page sản phẩm',
                'type' => 'landing-page',
                'industry' => [
                    'thuong-mai',
                    'Thương mại',
                ],
                'price' => 7800000,
                'year' => 2025,
                'description' => 'Ra mắt sản phẩm mới, chạy quảng cáo, thu thông tin và đo lường chuyển đổi.',
                'badge' => '',
                'duration' => '6 - 10 ngày',
                'is_featured' => true,
                'order' => 10,
                'features' => [
                    'lead',
                ],
                'tags' => [
                    'Sản phẩm mới',
                    'Quảng cáo',
                    'Tracking',
                ],
                'audiences' => [
                    'Doanh nghiệp hoạt động trong lĩnh vực thương mại',
                    'Đơn vị cần website rõ dịch vụ, dễ nhận khách và dễ quản trị',
                    'Doanh nghiệp muốn có nền tảng để tiếp tục làm SEO và nội dung',
                ],
                'pages' => [
                    'Hero bán hàng',
                    'Vấn đề & giải pháp',
                    'Lợi ích',
                    'Bảng giá / ưu đãi',
                    'FAQ',
                    'Form nhận tư vấn',
                ],
                'included_features' => [
                    'Giao diện responsive cho máy tính, tablet và điện thoại',
                    'Trang quản trị nội dung dễ cập nhật',
                    'Form liên hệ và nút gọi / Zalo nổi',
                    'SEO kỹ thuật nền tảng, sitemap và meta cơ bản',
                    'Tối ưu ảnh, cấu trúc heading và tốc độ tải trang',
                    'Hướng dẫn quản trị và bảo hành sau bàn giao',
                ],
                'customizations' => [
                    'Thay logo và bộ màu thương hiệu',
                    'Thay toàn bộ hình ảnh, nội dung và thông tin liên hệ',
                    'Điều chỉnh bố cục trang chủ theo ngành',
                    'Thêm hoặc bớt trang nội dung',
                    'Bổ sung form, Zalo OA, tracking hoặc tích hợp theo yêu cầu',
                ],
            ],
            [
                'code' => 'WABN-012',
                'slug' => 'company-basic-website-doanh-nghiep',
                'name' => 'Company Basic - Website doanh nghiệp gọn nhẹ',
                'type' => 'doanh-nghiep',
                'industry' => [
                    'thuong-mai',
                    'Doanh nghiệp dịch vụ',
                ],
                'price' => 8500000,
                'year' => 2025,
                'description' => 'Gói giao diện gọn, phù hợp doanh nghiệp mới cần hiện diện chuyên nghiệp và dễ quản trị.',
                'badge' => '',
                'duration' => '8 - 12 ngày',
                'is_featured' => true,
                'order' => 11,
                'features' => [
                    'lead',
                ],
                'tags' => [
                    'Giới thiệu',
                    'Dịch vụ',
                    'Liên hệ',
                ],
                'audiences' => [
                    'Doanh nghiệp hoạt động trong lĩnh vực doanh nghiệp dịch vụ',
                    'Đơn vị cần website rõ dịch vụ, dễ nhận khách và dễ quản trị',
                    'Doanh nghiệp muốn có nền tảng để tiếp tục làm SEO và nội dung',
                ],
                'pages' => [
                    'Trang chủ',
                    'Giới thiệu',
                    'Dịch vụ / Sản phẩm',
                    'Dự án / Thư viện',
                    'Tin tức / Kiến thức',
                    'Liên hệ',
                ],
                'included_features' => [
                    'Giao diện responsive cho máy tính, tablet và điện thoại',
                    'Trang quản trị nội dung dễ cập nhật',
                    'Form liên hệ và nút gọi / Zalo nổi',
                    'SEO kỹ thuật nền tảng, sitemap và meta cơ bản',
                    'Tối ưu ảnh, cấu trúc heading và tốc độ tải trang',
                    'Hướng dẫn quản trị và bảo hành sau bàn giao',
                ],
                'customizations' => [
                    'Thay logo và bộ màu thương hiệu',
                    'Thay toàn bộ hình ảnh, nội dung và thông tin liên hệ',
                    'Điều chỉnh bố cục trang chủ theo ngành',
                    'Thêm hoặc bớt trang nội dung',
                    'Bổ sung form, Zalo OA, tracking hoặc tích hợp theo yêu cầu',
                ],
            ],
        ];
    }
}
