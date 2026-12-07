<?php

use App\Support\FrontendMenuCache;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\PermissionRegistrar;

/**
 * Hosting moves to /dich-vu/hosting-domain-email; the Giải pháp and Sản phẩm pages and the
 * empty service categories are removed. Nothing redirects from the old addresses.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach ([['menu_items', 'url'], ['products', 'detail_url']] as [$table, $column]) {
            DB::table($table)->where($column, '/hosting-domain-email')->update([$column => '/dich-vu/hosting-domain-email']);
        }

        DB::table('menu_items')->whereIn('url', ['/giai-phap', '/san-pham'])->delete();

        // Packaged products pointed at the removed Giải pháp page; they now point at the service behind them.
        foreach (['crm' => 'crm-booking', 'booking' => 'crm-booking', 'erp' => 'phan-mem'] as $group => $slug) {
            DB::table('products')->where('detail_url', '/giai-phap')->where('group', $group)->update(['detail_url' => '/dich-vu/'.$slug]);
        }
        DB::table('products')->whereIn('detail_url', ['/giai-phap', '/san-pham'])->update(['detail_url' => null]);

        DB::table('pages')->whereIn('key', ['solutions', 'products'])->delete();

        // Service categories held no rows and no service used one.
        DB::table('slugs')->where('reference_type', 'App\\Models\\ServiceCategory')->delete();
        if (Schema::hasColumn('services', 'service_category_id')) {
            Schema::table('services', function (Blueprint $table): void {
                $table->dropConstrainedForeignId('service_category_id');
            });
        }
        Schema::dropIfExists('service_categories');
        DB::table('permissions')->where('name', 'like', '%:ServiceCategory')->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        app(FrontendMenuCache::class)->forgetAll();
    }

    /** The removed pages and categories are not restored. */
    public function down(): void {}
};
