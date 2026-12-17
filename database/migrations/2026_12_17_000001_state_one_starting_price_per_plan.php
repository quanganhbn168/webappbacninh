<?php

use App\Models\Service;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * A range such as 10 – 15 million left every budget between two plans without a plan.
 * Each plan now states where it starts and lasts until the next one. The landing page
 * service gets its real offer: one page, packs of 10 and 30, and a custom design.
 *
 * Only rows that still hold the old price are changed: a price edited in the admin stays.
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->change('Landing Page', '3.500.000 – 5.000.000đ', [
            'price_prefix' => 'Từ', 'price' => '3.000.000đ', 'price_suffix' => '/trang',
            'summary' => 'Một trang cho một chiến dịch, sản phẩm hoặc sự kiện.',
            'features' => ['Dựng theo khung có sẵn hoặc thiết kế riêng', 'Tối ưu hiển thị đa thiết bị', 'Tích hợp form, tracking', 'Tiết kiệm hơn với gói 10 và 30 trang'],
        ]);
        $this->change('Website Doanh nghiệp B2B', '10.000.000 – 15.000.000đ', [
            'price_prefix' => 'Từ', 'price' => '10.000.000đ',
            'summary' => 'Giới thiệu công ty, sản phẩm và nhận yêu cầu báo giá. Chi phí tăng theo số trang và tính năng.',
        ]);
        $this->change('Website Cao cấp / Hệ thống', '22.000.000đ', [
            'summary' => 'Khi website cần nối phần mềm, API hoặc chạy theo quy trình riêng.',
        ]);
        $this->change('Thuê Website trọn gói (WaaS)', '1.500.000 – 2.500.000đ', [
            'price_prefix' => 'Từ', 'price' => '1.500.000đ',
            'summary' => 'Trả theo tháng, không cần đầu tư lớn lúc đầu.',
        ]);

        // These two started below the cheapest plan of their own table.
        $this->change('Hosting Website', '500.000đ', ['price' => '1.500.000đ']);
        $this->change('Chăm sóc Website', '500.000đ', ['price' => '600.000đ']);

        $this->landingOffer();
        $this->rentalPrice();

        DB::table('services')->where('slug', 'landing-page')->where('timeline', '7 - 15 ngày')
            ->update(['timeline' => 'Từ 3 ngày', 'updated_at' => now()]);
    }

    /** The old prices are not kept: restore them from a backup if this has to be undone. */
    public function down(): void {}

    private function landingOffer(): void
    {
        $service = DB::table('services')->where('slug', 'landing-page')->value('id');
        $single = $this->plan('Landing cơ bản', '6.000.000đ');
        $pack = $this->plan('Landing quảng cáo', '9.000.000đ');
        if (! $service || ! $single || ! $pack) {
            return;
        }

        $framework = ['Giỏ hàng, voucher, đặt hàng COD', 'Làm trong 3 ngày một trang', 'Sửa 2 lần', 'Chưa gồm hosting và tên miền'];
        $this->update($single, [
            'name' => 'Theo khung có sẵn', 'price_prefix' => null, 'price' => '3.000.000đ', 'price_suffix' => '/trang',
            'summary' => 'Cần một trang để chạy quảng cáo ngay.', 'features' => $framework,
        ]);
        $this->update($pack, [
            'name' => 'Gói 10 trang theo khung', 'price_prefix' => null, 'price' => '20.000.000đ', 'price_suffix' => null,
            'badge' => 'Tiết kiệm 10 triệu', 'summary' => 'Chạy nhiều sản phẩm hoặc thử nhiều mẫu quảng cáo.', 'features' => $framework,
        ]);

        $new = [
            ['name' => 'Gói 30 trang theo khung', 'price' => '54.000.000đ', 'order' => 102,
                'summary' => 'Tiết kiệm 36 triệu so với làm lẻ từng trang.', 'features' => $framework],
            ['name' => 'Thiết kế riêng', 'price_prefix' => 'Từ', 'price' => '3.500.000đ', 'price_suffix' => '/trang', 'order' => 103,
                'summary' => 'Giao diện làm riêng theo thương hiệu và chiến dịch.',
                'features' => ['Thiết kế theo yêu cầu', 'Tối ưu hiển thị đa thiết bị', 'Tích hợp form, tracking']],
        ];
        foreach ($new as $plan) {
            $id = DB::table('pricing_plans')->insertGetId([
                'features' => json_encode($plan['features'], JSON_UNESCAPED_UNICODE),
                'show_in_table' => false, 'cta_label' => 'Nhận báo giá', 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
            ] + $plan);
            DB::table('priceables')->insert(['pricing_plan_id' => $id, 'priceable_type' => Service::class, 'priceable_id' => $service]);
        }

        // The shared "Landing Page" row sums up the plans this page now shows one by one.
        DB::table('priceables')->where('priceable_type', Service::class)->where('priceable_id', $service)
            ->whereIn('pricing_plan_id', DB::table('pricing_plans')->where('name', 'Landing Page')->where('show_in_table', true)->pluck('id'))
            ->delete();
    }

    /** The rental page said "contact us" while the price table had a price. */
    private function rentalPrice(): void
    {
        $service = DB::table('services')->where('slug', 'thue-website-tron-goi')->value('id');
        $plan = DB::table('pricing_plans')->where('name', 'Thuê Website trọn gói (WaaS)')->value('id');
        $link = ['priceable_type' => Service::class, 'priceable_id' => $service];
        if ($service && $plan && ! DB::table('priceables')->where($link)->exists()) {
            DB::table('priceables')->insert($link + ['pricing_plan_id' => $plan]);
        }
    }

    private function plan(string $name, string $price): ?int
    {
        return DB::table('pricing_plans')->where('name', $name)->where('price', $price)->value('id');
    }

    /** @param array<string, mixed> $values */
    private function change(string $name, string $oldPrice, array $values): void
    {
        if ($id = $this->plan($name, $oldPrice)) {
            $this->update($id, $values);
        }
    }

    /** @param array<string, mixed> $values */
    private function update(int $id, array $values): void
    {
        if (isset($values['features'])) {
            $values['features'] = json_encode($values['features'], JSON_UNESCAPED_UNICODE);
        }
        DB::table('pricing_plans')->where('id', $id)->update($values + ['updated_at' => now()]);
    }
};
