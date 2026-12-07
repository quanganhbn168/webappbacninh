<?php

use App\Models\Service;
use App\Support\FrontendMenuCache;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Every service page is now /dich-vu/{slug}. Saved links to the old addresses are rewritten
 * and the old index pages are removed; no redirects are left behind.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach ([['menu_items', 'url'], ['products', 'detail_url']] as [$table, $column]) {
            DB::table($table)->where($column, 'like', '/thiet-ke-website/%')
                ->update([$column => DB::raw("REPLACE($column, '/thiet-ke-website/', '/dich-vu/')")]);
            DB::table($table)->where($column, 'like', '/dich-vu-van-hanh/%')
                ->update([$column => DB::raw("REPLACE($column, '/dich-vu-van-hanh/', '/dich-vu/')")]);
            DB::table($table)->where($column, '/thiet-ke-website')->update([$column => '/dich-vu/website-doanh-nghiep']);
            DB::table($table)->where($column, '/dich-vu-van-hanh')->update([$column => '/dich-vu/hosting-bao-tri-website']);
        }

        // Services no longer answer at the site root.
        DB::table('slugs')->where('reference_type', Service::class)->delete();

        DB::table('pages')->whereIn('key', ['website-design', 'operations'])->delete();

        // The design service takes the card the removed "Thiết kế Website" page had.
        DB::table('services')->where('slug', 'website-doanh-nghiep')->whereNull('card_title')->update([
            'show_in_grid' => true,
            'card_title' => 'Website doanh nghiệp',
            'card_text' => 'Website B2B chuẩn SEO, dễ quản trị',
        ]);

        app(FrontendMenuCache::class)->forgetAll();
    }

    /** The old addresses are not restored. */
    public function down(): void {}
};
