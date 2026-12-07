<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Moves the price table to the B2B / maintenance / WaaS offer. Plans are changed in
 * place so the services that already use them keep their links.
 */
return new class extends Migration
{
    public function up(): void
    {
        $website = DB::table('pricing_groups')->where('slug', 'website')->value('id');
        $care = DB::table('pricing_groups')->where('slug', 'care')->value('id');
        $now = now();

        $this->change('Landing Page', $website, ['price_prefix' => null, 'price' => '3.500.000 – 5.000.000đ']);
        $this->change('Website Cơ bản', $website, [
            'name' => 'Website Doanh nghiệp B2B', 'price' => '10.000.000 – 15.000.000đ',
            'features' => json_encode(['Giao diện chuẩn nhận diện thương hiệu', 'Cấu trúc SEO kỹ thuật và Schema', 'Dễ dàng quản trị', 'Hỗ trợ 12 tháng'], JSON_UNESCAPED_UNICODE),
        ]);
        $this->change('Website Cao cấp / WebApp', $website, ['name' => 'Website Cao cấp / Hệ thống']);

        $old = DB::table('pricing_plans')->where('pricing_group_id', $website)->where('name', 'Website Nâng cao')->value('id');
        if ($old) {
            DB::table('priceables')->where('pricing_plan_id', $old)->delete();
            DB::table('pricing_plans')->where('id', $old)->delete();
        }

        if (! DB::table('pricing_plans')->where('pricing_group_id', $website)->where('name', 'Thuê Website trọn gói (WaaS)')->exists()) {
            DB::table('pricing_plans')->insert([
                'pricing_group_id' => $website, 'show_in_table' => true, 'name' => 'Thuê Website trọn gói (WaaS)',
                'price' => '1.500.000 – 2.500.000đ', 'price_suffix' => '/tháng',
                'features' => json_encode(['Bộ khung chuẩn ngành, triển khai nhanh', 'Đã gồm hạ tầng và vận hành', 'Không tốn chi phí đầu tư ban đầu lớn', 'Hỗ trợ chỉnh sửa nội dung'], JSON_UNESCAPED_UNICODE),
                'order' => 5, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now,
            ]);
        }

        $this->change('Chăm sóc kỹ thuật', $care, [
            'name' => 'Bảo trì Cơ bản', 'price' => '600.000đ', 'price_suffix' => '/tháng',
            'features' => json_encode(['Sao lưu dữ liệu định kỳ', 'Theo dõi website hoạt động', 'Hỗ trợ xử lý lỗi kỹ thuật', 'Cập nhật nhỏ'], JSON_UNESCAPED_UNICODE),
        ]);
        $this->change('Quản trị nội dung', $care, [
            'name' => 'Bảo trì Tiêu chuẩn', 'price' => '1.200.000đ', 'price_suffix' => '/tháng', 'is_featured' => true, 'badge' => 'Đề xuất',
            'summary' => 'Phù hợp doanh nghiệp có nội dung mới mỗi tháng.',
            'features' => json_encode(['Toàn bộ gói Cơ bản', 'Quản trị VPS tốc độ cao', 'Theo dõi Search Console', 'Chỉnh sửa nội dung hàng tháng'], JSON_UNESCAPED_UNICODE),
        ]);
        $this->change('Website tăng trưởng', $care, [
            'name' => 'Bảo trì Toàn diện', 'price' => '2.500.000đ', 'price_suffix' => '/tháng', 'is_featured' => false, 'badge' => null,
            'summary' => 'Phù hợp doanh nghiệp chạy quảng cáo và cần SEO kỹ thuật ổn định.',
            'features' => json_encode(['Toàn bộ gói Tiêu chuẩn', 'Tối ưu tốc độ và SEO kỹ thuật', 'Báo cáo hằng tháng', 'Ưu tiên hỗ trợ'], JSON_UNESCAPED_UNICODE),
        ]);
    }

    /** The old prices are not kept: restore them from a backup if this has to be undone. */
    public function down(): void {}

    /** @param array<string, mixed> $values */
    private function change(string $name, ?int $groupId, array $values): void
    {
        DB::table('pricing_plans')->where('pricing_group_id', $groupId)->where('name', $name)
            ->update($values + ['updated_at' => now()]);
    }
};
