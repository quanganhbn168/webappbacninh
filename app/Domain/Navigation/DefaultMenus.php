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
                    ['title' => 'Thiết kế website', 'url' => '/bang-gia/thiet-ke-website', 'icon' => 'app-window'],
                    ['title' => 'Landing page cho sale', 'url' => '/bang-gia/landing-cho-sale', 'icon' => 'smartphone'],
                    ['title' => 'Landing page cho nhóm sale', 'url' => '/bang-gia/landing-cho-nhom', 'icon' => 'users'],
                    ['title' => 'Phần mềm theo yêu cầu', 'url' => '/bang-gia/phan-mem', 'icon' => 'chart-column'],
                    ['title' => 'Hosting, tên miền, email', 'url' => '/bang-gia/hosting-ten-mien-email', 'icon' => 'server'],
                    ['title' => 'Bảo trì website', 'url' => '/bang-gia/bao-tri-website', 'icon' => 'shield-check'],
                ]],
                ['title' => 'Kiến thức', 'url' => '/kien-thuc'],
            ]],
            Menu::FOOTER_SERVICES => ['name' => 'Dịch vụ', 'items' => [
                ['title' => 'Thiết kế Website', 'url' => '/dich-vu/website-doanh-nghiep'],
                ['title' => 'Phần mềm doanh nghiệp', 'url' => '/dich-vu/phan-mem'],
                ['title' => 'CRM & Booking', 'url' => '/dich-vu/crm-booking'],
                ['title' => 'SEO & Nội dung', 'url' => '/dich-vu/seo-quang-cao'],
                ['title' => 'Quảng cáo & Tracking', 'url' => '/dich-vu/seo-quang-cao'],
                ['title' => 'Chăm sóc & Vận hành', 'url' => '/dich-vu/hosting-bao-tri-website'],
            ]],
            Menu::FOOTER_PRODUCTS => ['name' => 'Sản phẩm', 'items' => [
                ['title' => 'Website Spa', 'url' => '/mau-website/spa'],
                ['title' => 'Website Du lịch', 'url' => '/mau-website/du-lich'],
                ['title' => 'Website Nội thất', 'url' => '/mau-website/noi-that'],
                ['title' => 'Website Nhà hàng', 'url' => '/mau-website/nha-hang'],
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
        $columns = [
            'Thiết kế website' => [
                ['Website doanh nghiệp', '/dich-vu/website-doanh-nghiep', 'building-2'],
                ['Website bán hàng', '/dich-vu/website-ban-hang', 'shopping-cart'],
                ['Landing page', '/dich-vu/landing-page', 'target'],
                ['Thiết kế lại website', '/dich-vu/thiet-ke-lai-website', 'refresh-cw'],
                ['Thuê website trọn gói', '/dich-vu/thue-website-tron-goi', 'cloud'],
            ],
            'Tối ưu chuyển đổi' => [
                ['Landing page cho sale', '/landing/cho-sale', 'smartphone'],
                ['Landing page cho nhóm sale', '/landing/cho-nhom-sale', 'users'],
                ['SEO website', '/dich-vu/seo-website', 'search-check'],
                ['SEO và quảng cáo', '/dich-vu/seo-quang-cao', 'rocket'],
                ['Nội dung Facebook', '/dich-vu/noi-dung-facebook', 'brand-facebook'],
            ],
            'Chăm sóc website' => [
                ['Bảo trì website', '/dich-vu/hosting-bao-tri-website', 'server'],
                ['Hosting, tên miền, email', '/dich-vu/hosting-domain-email', 'globe'],
                ['Quản trị nội dung website', '/dich-vu/quan-tri-dang-bai-website', 'file-pen'],
                ['Đo lường và báo cáo', '/dich-vu/do-luong-bao-cao-website', 'chart-line'],
            ],
            'Phần mềm doanh nghiệp' => [
                ['Phần mềm theo yêu cầu', '/dich-vu/phan-mem', 'brain'],
                ['CRM và Booking', '/dich-vu/crm-booking', 'calendar-check'],
                ['Nâng cấp, tích hợp tính năng', '/dich-vu/nang-cap-tich-hop-website', 'puzzle'],
            ],
        ];

        return collect($columns)->flatMap(fn (array $links, string $column): array => array_map(
            fn (array $link): array => ['title' => $link[0], 'url' => $link[1], 'icon' => $link[2], 'column_title' => $column], $links,
        ))->values()->all();
    }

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
