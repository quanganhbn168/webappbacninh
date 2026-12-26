<?php

use App\Domain\Media\Actions\ImportLocalImage;
use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\Template;
use Database\Seeders\LandingPageSeeder;
use Database\Seeders\TemplateSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Two landing pages, edited in the admin, sell landing pages: one to a single salesperson, one to a
 * team. Their prices are plans of the price table like all others, each in a group of its own, so
 * both pages and /bang-gia read what the admin types once. The packages of 10 and 30 pages, until
 * now only on the landing page service, join the team's group. The running designs they show join
 * the catalog. Names an admin changed are left alone.
 */
return new class extends Migration
{
    private const RENAMED = [
        'website' => ['Thiết kế Website & WaaS', 'Làm website'],
        'software' => ['CRM & Phần mềm', 'Phần mềm riêng'],
        'hosting' => ['Hosting / Domain / Email', 'Hosting, tên miền, email'],
        'care' => ['Hạ tầng & Bảo trì', 'Bảo trì website'],
    ];

    private const MENU = [
        ['title' => 'Landing page cho sale', 'url' => '/landing/'.LandingPageSeeder::SALE, 'icon' => 'smartphone'],
        ['title' => 'Landing page cho nhóm sale', 'url' => '/landing/'.LandingPageSeeder::TEAM, 'icon' => 'users'],
    ];

    private const FRAMEWORK = ['Giỏ hàng, voucher, đặt hàng COD', 'Làm trong 3 ngày một trang', 'Sửa 2 lần', 'Chưa gồm hosting và tên miền'];

    private const TEAM_FEATURES = ['Làm trong 3 ngày một trang', 'Mỗi trang sửa 2 lần', 'Bán hàng thì có sẵn giỏ hàng, voucher, COD', 'Chưa gồm hosting và tên miền'];

    public function up(): void
    {
        foreach (self::RENAMED as $slug => [$before, $after]) {
            DB::table('pricing_groups')->where('slug', $slug)->where('name', $before)->update(['name' => $after]);
        }

        // Same order as the website group: they come right after it, before the software.
        $sale = $this->group('landing_sale', 'Landing cho sale');
        $team = $this->group('landing_team', 'Landing cho nhóm');

        // On a new install there are no plans yet; the seeder makes them all.
        if (DB::table('pricing_plans')->exists()) {
            DB::table('pricing_plans')->insert([
                'pricing_group_id' => $sale, 'show_in_table' => true, 'name' => 'Trọn gói cho sale', 'price' => '1.900.000đ', 'price_suffix' => 'năm đầu',
                'summary' => 'Giá ưu đãi tới hết 31/01/2027 hoặc khi hết 20 suất, sau đó 3.000.000đ.',
                'features' => json_encode(['Một trang theo mẫu có sẵn, làm trong 3 ngày, sửa 2 lần', 'Gồm tên miền và 12 tháng chạy trang', 'Từ năm thứ hai 700.000đ/năm, gồm gia hạn tên miền', 'Bán hết hàng, đổi sang dự án khác: 900.000đ/lần'], JSON_UNESCAPED_UNICODE),
                'cta_label' => 'Giữ giá này', 'order' => 1, 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
        foreach (DB::table('pricing_plans')->whereNull('pricing_group_id')->where('show_in_table', false)->whereIn('name', ['Gói 10 trang theo khung', 'Gói 30 trang theo khung'])->get() as $plan) {
            DB::table('pricing_plans')->where('id', $plan->id)->update(['pricing_group_id' => $team, 'show_in_table' => true]
                + (json_decode($plan->features, true) === self::FRAMEWORK ? ['features' => json_encode(self::TEAM_FEATURES, JSON_UNESCAPED_UNICODE)] : []));
        }

        (new TemplateSeeder)->addRunningLandings(app(ImportLocalImage::class));
        (new LandingPageSeeder)->run();

        $services = MenuItem::query()->whereNull('parent_id')->where('url', '/dich-vu')
            ->whereHas('menu', fn ($query) => $query->where('location', Menu::HEADER))->first();

        foreach ($services ? self::MENU : [] as $item) {
            if (! $services->children()->where('url', $item['url'])->exists()) {
                $services->children()->create($item + [
                    'menu_id' => $services->menu_id, 'is_active' => true,
                    'position' => (int) $services->children()->max('position') + 1,
                ]);
            }
        }
    }

    public function down(): void
    {
        MenuItem::query()->whereIn('url', array_column(self::MENU, 'url'))->get()->each->delete();
        DB::table('landing_pages')->whereIn('slug', [LandingPageSeeder::SALE, LandingPageSeeder::TEAM])->delete();
        Template::query()->whereIn('slug', array_column(TemplateSeeder::RUNNING_LANDINGS, 'slug'))->get()->each->delete();

        $groups = DB::table('pricing_groups')->whereIn('slug', ['landing_sale', 'landing_team'])->pluck('id', 'slug');
        DB::table('pricing_plans')->where('pricing_group_id', $groups['landing_team'] ?? 0)->update(['pricing_group_id' => null, 'show_in_table' => false]);
        DB::table('pricing_plans')->where('pricing_group_id', $groups['landing_sale'] ?? 0)->delete();
        DB::table('pricing_groups')->whereIn('id', $groups->values())->delete();

        foreach (self::RENAMED as $slug => [$before, $after]) {
            DB::table('pricing_groups')->where('slug', $slug)->where('name', $after)->update(['name' => $before]);
        }
    }

    private function group(string $slug, string $name): int
    {
        return DB::table('pricing_groups')->where('slug', $slug)->value('id') ?? DB::table('pricing_groups')->insertGetId([
            'slug' => $slug, 'name' => $name, 'is_tab' => true, 'order' => 1, 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }
};
