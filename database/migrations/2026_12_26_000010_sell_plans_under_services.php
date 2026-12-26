<?php

use App\Domain\Navigation\DefaultMenus;
use App\Models\Menu;
use App\Models\MenuItem;
use Database\Seeders\PricingPlanSeeder;
use Database\Seeders\ServiceCatalogSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * One structure for what is sold: category → service → plans. Plans used to sit in price groups, a
 * second list beside the services, so a plan had no page of its own and one price was typed in two
 * places. Every plan now belongs to a service; hosting, VPS, domains, email and the industries become
 * services; the price groups go. New texts are in database/data, read through the seeders, so that a
 * new install and a running site get the same ones. What an admin changed is left alone.
 */
return new class extends Migration
{
    /** @var array<string, array{0: string, 1: string, 2: bool}> category => name, description, sells websites (shows the designs) */
    private const CATEGORIES = [
        'thiet-ke-website' => ['Thiết kế website', 'Website thiết kế theo ngành nghề và mục tiêu của doanh nghiệp.', true],
        'thue-website' => ['Thuê website', 'Có website hoạt động ngay, thanh toán theo tháng.', false],
        'thiet-ke-landing-page' => ['Thiết kế landing page', 'Một trang cho một chiến dịch quảng cáo, một sản phẩm hoặc một dự án.', true],
        'ha-tang' => ['Hosting, tên miền, email','Máy chủ, địa chỉ website, email theo tên công ty và sao lưu dữ liệu.', false],
        'cham-soc-website' => ['Chăm sóc website','Bảo trì kỹ thuật, quản trị nội dung và nâng cấp tính năng.', false],
        'phan-mem-doanh-nghiep' => ['Phần mềm','Phần mềm quản lý, CRM và đặt lịch theo quy trình doanh nghiệp.', false],
        'seo-va-quang-cao' => ['SEO và quảng cáo','Tăng nhận diện, đưa khách hàng về website và đo lường hiệu quả.', false],
    ];

    /**
     * Their slugs were anchors only; they are now the addresses of category pages. "landingpage" was
     * made in the admin of the running site: it becomes the category of landing pages, not a second one.
     */
    private const SLUGS = ['landingpage' => 'thiet-ke-landing-page', 'van-hanh-ha-tang' => 'cham-soc-website', 'phan-mem-tang-truong' => 'phan-mem-doanh-nghiep'];

    /** The categories there before; one renamed in the admin keeps its words. */
    private const FORMER = [
        'thiet-ke-landing-page' => ['Landingpage', null],
        'thiet-ke-website' => ['Thiết kế website', 'Chọn theo việc website cần làm: giới thiệu năng lực, bán hàng, thu lead hay làm lại bản cũ.'],
        'phan-mem-doanh-nghiep' => ['Phần mềm & tăng trưởng', 'Phần mềm theo quy trình riêng, quản lý khách hàng và đưa khách về website.'],
        'cham-soc-website' => ['Vận hành & hạ tầng', 'Giữ website chạy ổn định, có nội dung mới và có người chịu trách nhiệm.'],
    ];

    /** Price group => the service that takes its plans when the seeder does not know them, and its comparison. */
    private const SERVICE_OF_GROUP = [
        'website' => 'website-doanh-nghiep',
        'landing_sale' => 'landing-page-cho-sale',
        'landing_team' => 'landing-page-cho-nhom-sale',
        'software' => 'phan-mem',
        'hosting' => 'hosting',
        'hosting_addon' => 'hosting',
        'care' => 'hosting-bao-tri-website',
    ];

    /** Rows that only summed up plans typed elsewhere. */
    private const SUMMARIES = [
        'website' => ['Landing Page'],
        'addon' => ['Hosting Website', 'Tên miền & Email', 'Chăm sóc Website', 'CRM & Phần mềm riêng'],
    ];

    /** Links of the header lists as shipped the day before; a list the admin changed is left alone. */
    private const MENU = [
        '/dich-vu' => [
            '/dich-vu/website-doanh-nghiep', '/dich-vu/website-ban-hang', '/dich-vu/landing-page', '/dich-vu/thiet-ke-lai-website', '/dich-vu/thue-website-tron-goi',
            '/landing/cho-sale', '/landing/cho-nhom-sale', '/dich-vu/seo-website', '/dich-vu/seo-quang-cao', '/dich-vu/noi-dung-facebook',
            '/dich-vu/hosting-bao-tri-website', '/dich-vu/hosting-domain-email', '/dich-vu/quan-tri-dang-bai-website', '/dich-vu/do-luong-bao-cao-website',
            '/dich-vu/phan-mem', '/dich-vu/crm-booking', '/dich-vu/nang-cap-tich-hop-website',
        ],
        '/bang-gia' => [
            '/bang-gia/thiet-ke-website', '/bang-gia/landing-cho-sale', '/bang-gia/landing-cho-nhom', '/bang-gia/phan-mem', '/bang-gia/hosting-ten-mien-email', '/bang-gia/bao-tri-website',
        ],
    ];

    public function up(): void
    {
        $this->addColumns();
        $this->categories();
        (new ServiceCatalogSeeder)->arrange();

        // A new install has no plans yet: its seeders create the rest.
        if (DB::table('pricing_plans')->exists()) {
            $this->dropSummaries();
            (new ServiceCatalogSeeder)->run();
            (new PricingPlanSeeder)->assign();
            $this->assignOtherPlans();
            $this->moveComparisons();
            (new PricingPlanSeeder)->compare();
            $this->menus();
        }
        DB::table('pages')->where('key', 'hosting')->delete();

        $this->dropPriceGroups();
    }

    /** Which plan sat in which group is not kept: restore the backup taken before the update. */
    public function down(): void
    {
        throw new RuntimeException('Không lùi được migration này. Khôi phục CSDL từ bản sao lưu trước khi cập nhật.');
    }

    private function addColumns(): void
    {
        Schema::table('services', function (Blueprint $table): void {
            $table->foreignId('template_category_id')->nullable()->constrained('template_categories')->nullOnDelete();
            $table->json('comparison')->nullable();
            $table->boolean('noindex')->default(false);
        });
        Schema::table('landing_pages', function (Blueprint $table): void {
            $table->foreignId('service_id')->nullable()->constrained('services')->nullOnDelete();
        });
        Schema::table('pricing_plans', function (Blueprint $table): void {
            $table->foreignId('service_id')->nullable()->after('id')->constrained('services')->nullOnDelete();
        });
        Schema::table('service_groups', function (Blueprint $table): void {
            $table->dropColumn('with_hosting_card');
        });
    }

    private function categories(): void
    {
        foreach (self::SLUGS as $before => $after) {
            DB::table('service_groups')->where('slug', $before)->update(['slug' => $after]);
        }
        foreach (self::FORMER as $slug => $former) {
            foreach (['name', 'description'] as $index => $column) {
                DB::table('service_groups')->where('slug', $slug)->where($column, $former[$index])->update([$column => self::CATEGORIES[$slug][$index]]);
            }
        }

        foreach (array_keys(self::CATEGORIES) as $order => $slug) {
            [$name, $description, $showsThemes] = self::CATEGORIES[$slug];
            if (DB::table('service_groups')->where('slug', $slug)->exists()) {
                DB::table('service_groups')->where('slug', $slug)->update(['order' => $order + 1]);

                continue;
            }
            DB::table('service_groups')->insert([
                'slug' => $slug, 'name' => $name, 'description' => $description, 'shows_themes' => $showsThemes,
                'order' => $order + 1, 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    private function dropSummaries(): void
    {
        foreach (self::SUMMARIES as $group => $names) {
            DB::table('pricing_plans')->where('pricing_group_id', DB::table('pricing_groups')->where('slug', $group)->value('id'))
                ->whereIn('name', $names)->delete();
        }
    }

    /** Plans added in the admin: the first service that shows them, else the one that took over their group. */
    private function assignOtherPlans(): void
    {
        $services = DB::table('services')->pluck('id', 'slug');
        $groups = DB::table('pricing_groups')->pluck('slug', 'id');

        foreach (DB::table('pricing_plans')->whereNull('service_id')->get() as $plan) {
            $service = DB::table('priceables')->where('pricing_plan_id', $plan->id)->where('priceable_type', App\Models\Service::class)->orderBy('priceable_id')->value('priceable_id')
                ?? $services[self::SERVICE_OF_GROUP[$groups[$plan->pricing_group_id] ?? ''] ?? ''] ?? null;
            if ($service) {
                DB::table('pricing_plans')->where('id', $plan->id)->update(['service_id' => $service]);
                DB::table('priceables')->insertOrIgnore(['pricing_plan_id' => $plan->id, 'priceable_type' => App\Models\Service::class, 'priceable_id' => $service]);
            }
        }
    }

    /** The answers for a plan that is gone or now belongs to another service go with it. */
    private function moveComparisons(): void
    {
        foreach (DB::table('pricing_groups')->whereNotNull('comparison')->get(['slug', 'comparison']) as $group) {
            $service = DB::table('services')->where('slug', self::SERVICE_OF_GROUP[$group->slug] ?? '')->whereNull('comparison')->value('id');
            if (! $service) {
                continue;
            }

            $keys = DB::table('priceables')->where('priceable_type', App\Models\Service::class)->where('priceable_id', $service)
                ->pluck('pricing_plan_id')->map(fn (int $id): string => 'p'.$id)->all();
            $rows = array_map(fn (array $row): array => ['values' => Arr::only($row['values'] ?? [], $keys)] + $row, json_decode($group->comparison, true) ?? []);
            if ($rows !== []) {
                DB::table('services')->where('id', $service)->update(['comparison' => json_encode($rows, JSON_UNESCAPED_UNICODE)]);
            }
        }
    }

    private function menus(): void
    {
        $header = Menu::query()->where('location', Menu::HEADER)->first();
        $new = collect(DefaultMenus::definitions()[Menu::HEADER]['items'])->keyBy('url');

        foreach ($header ? self::MENU : [] as $url => $shipped) {
            $item = $header->allItems()->whereNull('parent_id')->where('url', $url)->first();
            if (! $item || $item->children()->orderBy('position')->pluck('url')->all() !== $shipped) {
                continue;
            }

            $item->children()->get()->each->delete();
            foreach ($new[$url]['children'] as $position => $child) {
                $header->allItems()->create($child + ['parent_id' => $item->id, 'position' => $position, 'is_active' => true]);
            }
        }
        if ($header && ! $header->allItems()->where('url', '/cong-cu')->exists()) {
            $header->allItems()->create($new['/cong-cu'] + ['position' => (int) $header->allItems()->whereNull('parent_id')->max('position') + 1, 'is_active' => true]);
        }

        // Links left in menus the admin changed, and the industries of the footer.
        $moved = ['/dich-vu/hosting-domain-email' => '/dich-vu/hosting'];
        foreach (MenuItem::query()->whereIn('url', array_keys($moved))->get() as $item) {
            $item->update(['url' => $moved[$item->url]]);
        }
        $footer = Menu::query()->where('location', Menu::FOOTER_PRODUCTS)->first();
        foreach ($footer ? ['spa', 'du-lich', 'noi-that', 'nha-hang'] : [] as $industry) {
            $footer->allItems()->where('url', '/mau-website/'.$industry)->get()->each->update(['url' => '/dich-vu/website-'.$industry]);
        }
    }

    private function dropPriceGroups(): void
    {
        foreach (DB::table('landing_pages')->where('template', 'offer')->get(['id', 'content']) as $page) {
            DB::table('landing_pages')->where('id', $page->id)
                ->update(['content' => json_encode(Arr::except(json_decode($page->content, true), 'plan_group'), JSON_UNESCAPED_UNICODE)]);
        }

        Schema::table('pricing_plans', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('detail_group_id');
            $table->dropConstrainedForeignId('pricing_group_id');
            $table->dropColumn('show_in_table');
        });
        Schema::drop('pricing_groups');
        DB::table('permissions')->where('name', 'like', '%:PricingGroup')->delete();
    }
};
