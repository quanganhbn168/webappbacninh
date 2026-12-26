<?php

namespace Database\Seeders;

use App\Models\LandingPage;
use App\Models\Project;
use App\Models\Service;
use App\Models\ServiceGroup;
use App\Models\TemplateCategory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Schema;

/**
 * The services of database/data/services.php and the category of every service. The migration that
 * brought the categories to a running site calls this class, so each text is written once.
 */
class ServiceCatalogSeeder extends Seeder
{
    /** Service => the real projects its page shows. */
    private const PROJECTS = [
        'website-doanh-nghiep' => ['website-giai-phap-pos-camera-va-ha-tang-cong-nghe-cnetpos'],
        'website-du-lich' => [
            'thiet-ke-website-du-lich-hgtrip-nen-tang-gioi-thieu-tour-va-dat-dich-vu-du-lich-truc-tuyen',
            'website-dich-vu-xe-va-hanh-trinh-du-lich-camkhetravel',
            'website-xe-ghep-cam-khe-xanh',
        ],
        'landing-page-ban-san-pham' => [
            'landing-page-may-loc-khong-khi-mini-fresh-air',
            'landing-page-sua-tam-ponpon-huong-hoa-hong',
            'landing-page-kem-danh-rang-crest-3d-white-brilliance',
        ],
        'phan-mem' => ['he-thong-erpcrm-cnetpos'],
    ];

    /** Short names shipped before the catalog. */
    private const FORMER_NAMES = ['Landing Page', 'Phần mềm doanh nghiệp', 'CRM & Booking', 'SEO, Quảng cáo & Tracking'];

    /** The line under the short name; the services of database/data/services.php carry their own. */
    private const CARD_TEXTS = [
        'website-doanh-nghiep' => 'Website B2B chuẩn SEO, dễ quản trị',
        'website-ban-hang' => 'Danh mục sản phẩm, giỏ hàng, thanh toán và quản lý đơn.',
        'thiet-ke-lai-website' => 'Giao diện và cấu trúc mới, giữ dữ liệu và đường dẫn cũ.',
        'thue-website-tron-goi' => 'Website, hosting và hỗ trợ kỹ thuật trong một khoản phí tháng.',
        'landing-page' => 'Trang đích tối ưu chuyển đổi',
        'hosting-bao-tri-website' => 'Theo dõi, sao lưu, cập nhật và xử lý sự cố định kỳ.',
        'quan-tri-dang-bai-website' => 'Đăng bài, cập nhật sản phẩm, hình ảnh theo tháng.',
        'nang-cap-tich-hop-website' => 'Thêm chức năng, kết nối thanh toán, CRM và phần mềm khác.',
        'phan-mem' => 'Phát triển phần mềm theo nghiệp vụ riêng',
        'crm-booking' => 'Quản lý khách hàng, đặt lịch, tự động hóa',
        'seo-website' => 'Tối ưu kỹ thuật, nội dung và từ khóa cho website.',
        'seo-quang-cao' => 'Tối ưu SEO, chạy quảng cáo, đo lường hiệu quả',
        'noi-dung-facebook' => 'Bài viết và hình ảnh cho Fanpage theo lịch hằng tháng.',
        'do-luong-bao-cao-website' => 'Cài đặt đo lường, báo cáo truy cập và liên hệ từ website.',
    ];

    /**
     * Creates the missing services once; services edited in the admin are never overwritten.
     */
    public function run(): void
    {
        foreach (require database_path('data/services.php') as $slug => $row) {
            if (Service::query()->where('slug', $slug)->exists()) {
                continue;
            }

            $industry = isset($row['industry']) ? TemplateCategory::query()->where('slug', $row['industry'])->first() : null;
            $service = Service::query()->create(Arr::except($row, ['industry', 'landing']) + self::placeOf($slug) + [
                'slug' => $slug,
                'template_category_id' => $industry?->id,
                'content' => $industry?->content,
                'faqs' => $industry?->faqs,
                'is_landing' => true,
                'is_active' => true,
            ]);
            // The article now belongs to the service; the industry page only lists designs.
            $industry?->update(['content' => null, 'faqs' => null]);

            if (isset($row['landing'])) {
                LandingPage::query()->where('slug', $row['landing'])->whereNull('service_id')->update(['service_id' => $service->id]);
            }
        }

        foreach (self::PROJECTS as $slug => $projects) {
            Service::query()->where('slug', $slug)->first()
                ?->projects()->syncWithoutDetaching(Project::query()->whereIn('slug', $projects)->pluck('id'));
        }
    }

    /** Puts services that were there before the categories where they belong. A name typed in the admin stays. */
    public function arrange(): void
    {
        foreach (Service::query()->get() as $service) {
            if ($place = self::placeOf($service->slug)) {
                $typed = in_array($service->card_title, [null, '', ...self::FORMER_NAMES], true) ? [] : ['card_title' => $service->card_title];
                $typed += filled($service->card_text) ? ['card_text' => $service->card_text] : [];
                $service->update($typed + $place);
            }
        }
    }

    /**
     * Category, order and card of a service of the catalog; nothing for any other service.
     *
     * @return array{service_group_id?: int|null, order?: int, card_title?: string, card_text?: string}
     */
    public static function placeOf(string $slug): array
    {
        foreach (array_values($catalog = require database_path('data/service-catalog.php')) as $index => $services) {
            if (isset($services[$slug])) {
                return [
                    'order' => $index * 100 + array_search($slug, array_keys($services), true),
                    'card_title' => $services[$slug],
                    // The categories are not there yet when an earlier migration runs the seeder.
                ] + (isset(self::CARD_TEXTS[$slug]) ? ['card_text' => self::CARD_TEXTS[$slug]] : []) + (Schema::hasTable('service_groups') ? ['service_group_id' => ServiceGroup::defaultIdFor(array_keys($catalog)[$index])] : []);
            }
        }

        return [];
    }
}
