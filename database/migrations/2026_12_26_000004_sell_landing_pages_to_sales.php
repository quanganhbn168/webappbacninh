<?php

use App\Domain\Media\Actions\ImportLocalImage;
use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\PricingGroup;
use App\Models\PricingPlan;
use App\Models\Template;
use Database\Seeders\LandingPageSeeder;
use Database\Seeders\PricingPlanSeeder;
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

    public function up(): void
    {
        foreach (self::RENAMED as $slug => [$before, $after]) {
            DB::table('pricing_groups')->where('slug', $slug)->where('name', $before)->update(['name' => $after]);
        }

        // Same order as the website group: they come right after it, before the software.
        $sale = PricingGroup::query()->firstOrCreate(['slug' => 'landing_sale'], ['name' => 'Landing cho sale', 'is_tab' => true, 'order' => 1, 'is_active' => true]);
        $team = PricingGroup::query()->firstOrCreate(['slug' => 'landing_team'], ['name' => 'Landing cho nhóm', 'is_tab' => true, 'order' => 1, 'is_active' => true]);

        PricingPlan::query()->firstOrCreate(
            ['pricing_group_id' => $sale->id, 'name' => PricingPlanSeeder::SALE_PLAN['name']],
            PricingPlanSeeder::SALE_PLAN + ['order' => 1, 'is_active' => true],
        );
        PricingPlan::query()->whereNull('pricing_group_id')->where('show_in_table', false)
            ->whereIn('name', ['Gói 10 trang theo khung', 'Gói 30 trang theo khung'])->get()
            ->each(fn (PricingPlan $plan): bool => $plan->update(['pricing_group_id' => $team->id, 'show_in_table' => true]
                + ($plan->features === PricingPlanSeeder::FRAMEWORK ? ['features' => PricingPlanSeeder::TEAM_FEATURES] : [])));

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

        $groups = PricingGroup::query()->whereIn('slug', ['landing_sale', 'landing_team'])->pluck('id', 'slug');
        PricingPlan::query()->where('pricing_group_id', $groups['landing_team'] ?? 0)->update(['pricing_group_id' => null, 'show_in_table' => false]);
        PricingPlan::query()->where('pricing_group_id', $groups['landing_sale'] ?? 0)->delete();
        PricingGroup::query()->whereKey($groups->values())->delete();

        foreach (self::RENAMED as $slug => [$before, $after]) {
            DB::table('pricing_groups')->where('slug', $slug)->where('name', $after)->update(['name' => $before]);
        }
    }
};
