<?php

use Database\Seeders\PricingPlanSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * /bang-gia becomes a list of price tables; each group has its own page, with a comparison of its
 * plans that used to be typed in the view of the website group alone.
 */
return new class extends Migration
{
    /** @var array<string, array{0: string, 1: string, 2: string, 3?: string}> slug => path, icon, summary, group sold beside it */
    private const PAGES = [
        'website' => ['thiet-ke-website', 'app-window', 'Landing page, website doanh nghiệp, website cao cấp và thuê website trọn gói theo tháng.', 'addon'],
        'landing_sale' => ['landing-cho-sale', 'smartphone', 'Landing page theo mẫu cho sale bất động sản, ô tô, đã bao gồm tên miền.'],
        'landing_team' => ['landing-cho-nhom', 'users', 'Gói 10 và 30 trang cho nhóm sale, sàn bất động sản, đại lý ô tô.'],
        'software' => ['phan-mem', 'chart-column', 'CRM, đặt lịch và phần mềm quản lý theo quy trình doanh nghiệp.'],
        'hosting' => ['hosting-ten-mien-email', 'server', 'Hosting, tên miền và email doanh nghiệp, cấu hình đồng bộ.', 'hosting_addon'],
        'care' => ['bao-tri-website', 'shield-check', 'Sao lưu, xử lý sự cố và cập nhật nội dung website hằng tháng.'],
    ];

    public function up(): void
    {
        Schema::table('pricing_groups', function (Blueprint $table): void {
            $table->string('path', 120)->nullable()->unique()->after('slug');
            $table->string('icon', 60)->nullable()->after('name');
            $table->string('summary', 500)->nullable()->after('icon');
            $table->json('comparison')->nullable()->after('summary');
            $table->foreignId('extra_group_id')->nullable()->after('comparison')->constrained('pricing_groups')->nullOnDelete();
        });

        foreach (self::PAGES as $slug => $page) {
            DB::table('pricing_groups')->where('slug', $slug)->update([
                'path' => $page[0], 'icon' => $page[1], 'summary' => $page[2],
                'extra_group_id' => isset($page[3]) ? DB::table('pricing_groups')->where('slug', $page[3])->value('id') : null,
            ]);
        }
        // Groups an admin added as a tab get an address too.
        foreach (DB::table('pricing_groups')->whereNull('path')->where('is_tab', true)->pluck('slug', 'id') as $id => $slug) {
            DB::table('pricing_groups')->where('id', $id)->update(['path' => str_replace('_', '-', $slug)]);
        }

        // On a new install there are no plans yet; the seeder fills the comparison after making them.
        (new PricingPlanSeeder)->compareGroups();
    }

    public function down(): void
    {
        Schema::table('pricing_groups', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('extra_group_id');
            $table->dropUnique(['path']);
            $table->dropColumn(['path', 'icon', 'summary', 'comparison']);
        });
    }
};
