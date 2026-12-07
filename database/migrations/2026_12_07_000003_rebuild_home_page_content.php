<?php

use App\Domain\Media\Actions\ImportLocalImage;
use App\Models\Menu;
use App\Support\FrontendMenuCache;
use Database\Seeders\ServiceSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The home page moves to the B2B / maintenance / WaaS offer: its hero texts, the WaaS service
 * page its card links to, and a header reduced to five entries (Công cụ goes to the footer).
 */
return new class extends Migration
{
    private const HEADER_KEEP = ['/dich-vu', '/kho-giao-dien', '/du-an', '/bang-gia', '/kien-thuc'];

    public function up(): void
    {
        DB::table('pages')->where('key', 'home')->update([
            'banner_eyebrow' => 'Đối tác Kỹ thuật Website và Hạ tầng Doanh nghiệp tại Bắc Ninh',
            'banner_title' => 'Thiết kế Website Doanh nghiệp & Vận hành Hạ tầng Trọn gói',
            'banner_highlight' => null,
            'banner_subtitle' => 'Không dừng lại ở việc làm xong rồi bàn giao. Chúng tôi xây dựng website chuẩn SEO kỹ thuật, tốc độ tải nhanh và đồng hành quản trị hạ tầng, bảo trì định kỳ để doanh nghiệp yên tâm khai thác khách hàng.',
            'meta_title' => 'Thiết kế website doanh nghiệp và bảo trì hạ tầng tại Bắc Ninh',
            'meta_description' => 'WebApp Bắc Ninh thiết kế website doanh nghiệp chuẩn SEO kỹ thuật, quản trị VPS, sao lưu và bảo trì định kỳ. Kiểm tra sức khỏe website miễn phí.',
            'updated_at' => now(),
        ]);

        // Creates the WaaS service page; services that already exist are left alone.
        (new ServiceSeeder)->run(app(ImportLocalImage::class));

        $this->header();
        $this->footer();

        app(FrontendMenuCache::class)->forgetAll();
    }

    /** The old header is not restored: edit the menu under Nội dung → Menu. */
    public function down(): void {}

    private function header(): void
    {
        $menu = DB::table('menus')->where('location', Menu::HEADER)->value('id');
        if (! $menu) {
            return;
        }

        DB::table('menu_items')->where('menu_id', $menu)->whereNull('parent_id')
            ->whereNotIn('url', self::HEADER_KEEP)->delete();

        $services = DB::table('menu_items')->where('menu_id', $menu)->whereNull('parent_id')->where('url', '/dich-vu')->first();
        if ($services) {
            DB::table('menu_items')->where('parent_id', $services->id)->delete();
            foreach ([
                ['Hạ tầng & Bảo trì Website', '/dich-vu-van-hanh/hosting-bao-tri-website', 'server'],
                ['Thiết kế Website Doanh nghiệp B2B', '/thiet-ke-website/website-doanh-nghiep', 'building-2'],
                ['Thuê Website trọn gói (WaaS)', '/dich-vu/thue-website-tron-goi', 'cloud'],
            ] as $position => [$title, $url, $icon]) {
                DB::table('menu_items')->insert([
                    'menu_id' => $menu, 'parent_id' => $services->id, 'title' => $title, 'url' => $url, 'icon' => $icon,
                    'is_mega' => false, 'open_in_new_tab' => false, 'position' => $position, 'is_active' => true,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }
    }

    private function footer(): void
    {
        $menu = DB::table('menus')->where('location', Menu::FOOTER_ABOUT)->value('id');
        if (! $menu || DB::table('menu_items')->where('menu_id', $menu)->where('url', '/cong-cu')->exists()) {
            return;
        }

        DB::table('menu_items')->insert([
            'menu_id' => $menu, 'title' => 'Công cụ miễn phí', 'url' => '/cong-cu', 'is_mega' => false, 'open_in_new_tab' => false,
            'position' => (int) DB::table('menu_items')->where('menu_id', $menu)->max('position') + 1, 'is_active' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }
};
