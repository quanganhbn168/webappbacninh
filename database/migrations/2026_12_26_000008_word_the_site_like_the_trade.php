<?php

use App\Models\Page;
use Database\Seeders\PageSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The banners and price tables use the words of the trade (thiết kế, quản trị, bảo trì) instead of
 * the homely ones written on the same day. A text edited in the admin since then is left alone.
 */
return new class extends Migration
{
    /** Page => the texts being replaced; the new ones are in PageSeeder. */
    private const BANNERS = [
        'home' => [
            'banner_eyebrow' => 'Web làm xong vẫn có người lo',
            'banner_subtitle' => 'Website đẹp, mở nhanh, làm đúng chuẩn Google. Bàn giao rồi chúng tôi vẫn lo tiếp: sao lưu, sửa lỗi, cập nhật nội dung, để anh chị yên tâm bán hàng.',
        ],
        'services' => [
            'banner_eyebrow' => 'Cần việc nào lấy việc đó',
            'banner_subtitle' => 'Làm web, trông web, chạy quảng cáo, viết phần mềm riêng. Có hợp đồng, có người chịu trách nhiệm từ đầu tới cuối.',
        ],
        'projects' => [
            'banner_highlight' => 'chúng tôi đã làm xong',
            'banner_subtitle' => 'Web du lịch, web dịch vụ, landing page và phần mềm quản lý. Bấm vào từng dự án để xem chúng tôi đã làm những gì.',
        ],
        'pricing' => [
            'banner_title' => 'Bảng giá làm website và trông website',
            'banner_highlight' => 'để anh chị tính trước',
            'banner_subtitle' => 'Gói nào gồm những gì đều ghi rõ. Phần nào phát sinh, chúng tôi báo trước, anh chị đồng ý mới làm.',
        ],
        'articles' => [
            'banner_title' => 'Kiến thức làm web',
            'banner_highlight' => 'nên đọc trước khi bỏ tiền',
            'banner_subtitle' => 'Tên miền, hosting, giá cả, SEO: viết cho người không rành kỹ thuật, đọc xong là tự quyết được.',
        ],
        'contact' => [
            'banner_highlight' => 'kể việc anh chị cần làm',
            'banner_subtitle' => 'Gọi, nhắn Zalo hoặc để lại số. Chúng tôi hỏi thêm vài câu rồi nói cách làm và báo giá.',
        ],
        'about' => [
            'banner_title' => 'Chúng tôi làm website, rồi ở lại trông website.',
            'banner_subtitle' => 'Web dễ hiểu, dễ dùng, anh chị tự sửa được. Xong rồi vẫn có người lo máy chủ, nội dung, SEO và viết thêm phần mềm khi cần tới.',
        ],
        'agency' => [
            'banner_title' => 'Anh chị lo khách hàng. Chúng tôi lo phần website.',
            'banner_subtitle' => 'Nhận làm web, landing page, sửa lỗi, trông web hoặc từng phần riêng, dưới tên thương hiệu của anh chị.',
        ],
    ];

    /** Price table => [before, after]. */
    private const PRICE_GROUPS = [
        'website' => ['Làm website', 'Thiết kế website'],
        'software' => ['Phần mềm riêng', 'Phần mềm theo yêu cầu'],
        'landing_sale' => ['Landing cho sale', 'Landing page cho sale'],
        'landing_team' => ['Landing cho nhóm', 'Landing page cho nhóm sale'],
    ];

    private const REDESIGN = ['Làm lại website cũ nhưng giữ phần dữ liệu còn giá trị', 'Thiết kế lại website, giữ nguyên dữ liệu có giá trị'];

    public function up(): void
    {
        DB::table('services')->where('slug', 'thiet-ke-lai-website')->where('title', self::REDESIGN[0])->update(['title' => self::REDESIGN[1]]);
        foreach (self::BANNERS as $key => $texts) {
            foreach ($texts as $column => $before) {
                $this->change($key, $column, $before, PageSeeder::BANNERS[$key][$column]);
            }
        }
        // The next migration but one drops the price groups; the tests run this one again after it.
        foreach (Schema::hasTable('pricing_groups') ? self::PRICE_GROUPS : [] as $slug => [$before, $after]) {
            DB::table('pricing_groups')->where('slug', $slug)->where('name', $before)->update(['name' => $after]);
        }
    }

    public function down(): void
    {
        DB::table('services')->where('slug', 'thiet-ke-lai-website')->where('title', self::REDESIGN[1])->update(['title' => self::REDESIGN[0]]);
        foreach (self::BANNERS as $key => $texts) {
            foreach ($texts as $column => $before) {
                $this->change($key, $column, PageSeeder::BANNERS[$key][$column], $before);
            }
        }
        foreach (self::PRICE_GROUPS as $slug => [$before, $after]) {
            DB::table('pricing_groups')->where('slug', $slug)->where('name', $after)->update(['name' => $before]);
        }
    }

    private function change(string $key, string $column, string $from, string $to): void
    {
        DB::table('pages')->where('key', $key)->where($column, $from)->update([$column => $to, 'updated_at' => now()]);
        Cache::forget(Page::cacheKey($key));
    }
};
