<?php

use Database\Seeders\PricingPlanSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Pressing a row under "Dịch vụ bổ sung" opens a price page instead of a blank request form. The
 * services sold beside hosting get that page; the rows on the website page point to the page of
 * another group and take their price from it, so one price is no longer typed in two places.
 */
return new class extends Migration
{
    private const ADDONS_BEFORE = ['name' => 'Add-on Hosting (trang Hosting)', 'is_tab' => false];

    private const ADDONS = [
        'name' => 'Tên miền, email, SSL và sao lưu', 'is_tab' => true, 'path' => 'ten-mien-email-ssl', 'icon' => 'globe',
        'summary' => 'Đăng ký tên miền, email doanh nghiệp, chứng chỉ SSL và sao lưu dữ liệu.',
    ];

    public function up(): void
    {
        Schema::table('pricing_plans', function (Blueprint $table): void {
            $table->foreignId('detail_group_id')->nullable()->after('pricing_group_id')->constrained('pricing_groups')->nullOnDelete();
        });

        DB::table('pricing_groups')->where('slug', 'hosting_addon')->where(self::ADDONS_BEFORE)->update(self::ADDONS);

        // This row said "Từ 350.000đ/năm" while the domain it sells was "Theo giá thị trường" on the hosting page.
        DB::table('pricing_plans')->where('name', 'Tên miền & Email')->where('price', '350.000đ')
            ->update(['price_prefix' => null, 'price' => 'Theo giá thị trường', 'price_suffix' => null]);

        // On a new install there are no plans yet; the seeder does this after making them.
        (new PricingPlanSeeder)->linkExtras();
        (new PricingPlanSeeder)->describeHostingAddons();
    }

    public function down(): void
    {
        DB::table('pricing_groups')->where('slug', 'hosting_addon')->where('path', self::ADDONS['path'])
            ->update(self::ADDONS_BEFORE + ['path' => null, 'icon' => null, 'summary' => null]);

        Schema::table('pricing_plans', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('detail_group_id');
        });
    }
};
