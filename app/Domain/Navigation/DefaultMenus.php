<?php

namespace App\Domain\Navigation;

use App\Models\Menu;
use Illuminate\Support\Arr;

/**
 * The navigation shipped with the approved interface. Used to seed a fresh
 * install; afterwards the menus are edited under Nội dung → Menu.
 */
final class DefaultMenus
{
    /**
     * @return array<string, array{name: string, items: array<int, array<string, mixed>>}>
     */
    public static function definitions(): array
    {
        return [
            Menu::HEADER => ['name' => 'Menu chính', 'items' => [
                ['title' => 'Dịch vụ', 'url' => '/dich-vu', 'is_mega' => true, 'children' => self::services()],
                ['title' => 'Kho giao diện', 'url' => '/kho-giao-dien', 'is_mega' => true, 'children' => [...self::designWays(), ...self::industries()]],
                ['title' => 'Dự án', 'url' => '/du-an'],
                ['title' => 'Bảng giá', 'url' => '/bang-gia', 'children' => [
                    ['title' => 'Giá thiết kế website', 'url' => '/bang-gia#thiet-ke-website', 'icon' => 'app-window'],
                    ['title' => 'Giá thuê website', 'url' => '/bang-gia#thue-website', 'icon' => 'refresh-cw'],
                    ['title' => 'Giá landing page', 'url' => '/bang-gia#thiet-ke-landing-page', 'icon' => 'target'],
                    ['title' => 'Giá hosting, tên miền, email', 'url' => '/bang-gia#ha-tang', 'icon' => 'server'],
                    ['title' => 'Giá chăm sóc website', 'url' => '/bang-gia#cham-soc-website', 'icon' => 'shield-check'],
                    ['title' => 'Giá phần mềm', 'url' => '/bang-gia#phan-mem-doanh-nghiep', 'icon' => 'brain'],
                    ['title' => 'Giá SEO và quảng cáo', 'url' => '/bang-gia#seo-va-quang-cao', 'icon' => 'rocket'],
                ]],
                ['title' => 'Kiến thức', 'url' => '/kien-thuc'],
                ['title' => 'Công cụ', 'url' => '/cong-cu'],
            ]],
            Menu::FOOTER_SERVICES => ['name' => 'Dịch vụ', 'items' => [
                ['title' => 'Thiết kế website', 'url' => '/dich-vu/thiet-ke-website'],
                ['title' => 'Thuê website', 'url' => '/dich-vu/thue-website'],
                ['title' => 'Thiết kế landing page', 'url' => '/dich-vu/thiet-ke-landing-page'],
                ['title' => 'Hosting, tên miền, email', 'url' => '/dich-vu/ha-tang'],
                ['title' => 'Chăm sóc website', 'url' => '/dich-vu/cham-soc-website'],
                ['title' => 'Phần mềm', 'url' => '/dich-vu/phan-mem-doanh-nghiep'],
                ['title' => 'SEO và quảng cáo', 'url' => '/dich-vu/seo-va-quang-cao'],
            ]],
            Menu::FOOTER_PRODUCTS => ['name' => 'Sản phẩm', 'items' => [
                ['title' => 'Website Spa', 'url' => '/dich-vu/website-spa'],
                ['title' => 'Website Du lịch', 'url' => '/dich-vu/website-du-lich'],
                ['title' => 'Website Nội thất', 'url' => '/dich-vu/website-noi-that'],
                ['title' => 'Website Nhà hàng', 'url' => '/dich-vu/website-nha-hang'],
                ['title' => 'CRM & Booking', 'url' => '/dich-vu/crm-booking'],
                ['title' => 'Mini ERP', 'url' => '/dich-vu/phan-mem'],
            ]],
            Menu::FOOTER_ABOUT => ['name' => 'Về chúng tôi', 'items' => [
                ['title' => 'Giới thiệu', 'url' => '/gioi-thieu'],
                ['title' => 'Dự án tiêu biểu', 'url' => '/du-an'],
                ['title' => 'Bảng giá', 'url' => '/bang-gia'],
                ['title' => 'Kiến thức', 'url' => '/kien-thuc'],
                ['title' => 'Hợp tác Agency', 'url' => '/hop-tac-agency'],
                ['title' => 'Công cụ miễn phí', 'url' => '/cong-cu'],
                ['title' => 'Liên hệ', 'url' => '/lien-he'],
            ]],
        ];
    }

    /** Every service page, by what the visitor wants done. @return array<int, array<string, string>> */
    private static function services(): array
    {
        $catalog = require database_path('data/service-catalog.php');

        return collect(self::SERVICE_COLUMNS)->flatMap(fn (array $categories, string $column) => collect($categories)
            ->flatMap(fn (string $category): array => $catalog[$category])
            ->map(fn (string $name, string $slug): array => [
                'title' => $name, 'url' => self::LANDINGS[$slug] ?? '/dich-vu/'.$slug, 'icon' => self::SERVICE_ICONS[$slug], 'column_title' => $column,
            ])->values(),
        )->all();
    }

    /** Column of the services menu => the categories of services in it. */
    private const SERVICE_COLUMNS = [
        'Thiết kế website' => ['thiet-ke-website'],
        'Landing page' => ['thiet-ke-landing-page'],
        'Hosting, tên miền, email' => ['ha-tang'],
        'Thuê và chăm sóc website' => ['thue-website', 'cham-soc-website'],
        'SEO và quảng cáo' => ['seo-va-quang-cao'],
        'Phần mềm' => ['phan-mem-doanh-nghiep'],
    ];

    /** Services sold by a landing page of their own. */
    private const LANDINGS = [
        'landing-page-cho-sale' => '/landing/cho-sale',
        'landing-page-cho-nhom-sale' => '/landing/cho-nhom-sale',
    ];

    private const SERVICE_ICONS = [
        'website-doanh-nghiep' => 'building-2',
        'website-ban-hang' => 'shopping-cart',
        'website-san-xuat' => 'factory',
        'website-noi-that' => 'sofa',
        'website-du-lich' => 'plane',
        'website-nha-hang' => 'utensils',
        'website-spa' => 'flower-2',
        'website-giao-duc' => 'graduation-cap',
        'thiet-ke-lai-website' => 'refresh-cw',
        'thue-website-tron-goi' => 'app-window',
        'landing-page' => 'target',
        'landing-page-bat-dong-san' => 'house',
        'landing-page-o-to' => 'car',
        'landing-page-ban-san-pham' => 'shopping-bag',
        'landing-page-cho-sale' => 'smartphone',
        'landing-page-cho-nhom-sale' => 'users',
        'hosting' => 'server',
        'vps' => 'cloud',
        'ten-mien' => 'globe',
        'email-doanh-nghiep' => 'mail',
        'chung-chi-ssl' => 'lock',
        'sao-luu-du-lieu' => 'hard-drive',
        'hosting-bao-tri-website' => 'shield-check',
        'quan-tri-dang-bai-website' => 'file-pen',
        'nang-cap-tich-hop-website' => 'puzzle',
        'phan-mem' => 'brain',
        'crm-booking' => 'calendar-check',
        'seo-website' => 'search-check',
        'seo-quang-cao' => 'rocket',
        'noi-dung-facebook' => 'brand-facebook',
        'do-luong-bao-cao-website' => 'chart-line',
    ];

    /** @return array<int, array<string, string>> */
    private static function designWays(): array
    {
        return array_map(fn (array $way): array => $way + ['column_title' => 'Hình thức thiết kế'], [
            ['title' => 'Thiết kế theo mẫu có sẵn', 'url' => '/kho-giao-dien', 'icon' => 'layout-grid', 'description' => 'Tùy chỉnh logo, màu sắc và nội dung theo thương hiệu.', 'badge' => 'Nhanh nhất'],
            ['title' => 'Thiết kế theo website tham khảo', 'url' => '/lien-he', 'icon' => 'link', 'description' => 'Gửi website anh chị thích, chúng tôi phát triển theo nhận diện riêng.'],
            ['title' => 'Thiết kế theo yêu cầu', 'url' => '/dich-vu/website-doanh-nghiep', 'icon' => 'pen-tool', 'description' => 'Giao diện độc quyền, tính năng theo quy trình doanh nghiệp.'],
        ]);
    }

    /** The industry pages of the theme catalog. @return array<int, array<string, string>> */
    private static function industries(): array
    {
        $industries = [
            'bat-dong-san' => ['Bất động sản', 'house'],
            'o-to' => ['Ô tô', 'car'],
            'du-lich' => ['Du lịch', 'plane'],
            'dien-gia-dung' => ['Điện gia dụng', 'washing-machine'],
            'giao-duc' => ['Giáo dục', 'graduation-cap'],
            'may-moc-thiet-bi' => ['Máy móc - thiết bị', 'cog'],
            'nha-hang' => ['Nhà hàng - ẩm thực', 'utensils'],
            'noi-that' => ['Nội thất - xây dựng', 'sofa'],
            'san-xuat' => ['Sản xuất', 'factory'],
            'spa' => ['Spa - làm đẹp', 'flower-2'],
            'thuong-mai' => ['Thương mại', 'shopping-bag'],
        ];

        return array_map(fn (string $slug, array $industry): array => [
            'title' => $industry[0], 'url' => '/mau-website/'.$slug, 'icon' => $industry[1], 'column_title' => 'Giao diện theo ngành',
        ], array_keys($industries), $industries);
    }

    /**
     * Creates each menu that does not exist yet; existing menus are left untouched.
     */
    public static function install(): void
    {
        foreach (self::definitions() as $location => $definition) {
            if (Menu::query()->where('location', $location)->exists()) {
                continue;
            }

            $menu = Menu::query()->create(['name' => $definition['name'], 'location' => $location, 'is_active' => true]);
            self::createItems($menu, $definition['items']);
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     */
    private static function createItems(Menu $menu, array $items, ?int $parentId = null): void
    {
        foreach ($items as $position => $item) {
            $created = $menu->allItems()->create(Arr::except($item, 'children') + [
                'parent_id' => $parentId,
                'position' => $position,
                'is_active' => true,
            ]);

            self::createItems($menu, $item['children'] ?? [], $created->id);
        }
    }
}
