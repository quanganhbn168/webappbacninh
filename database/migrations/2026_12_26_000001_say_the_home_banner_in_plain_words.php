<?php

use App\Models\Page;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * The small line and the paragraph around the home heading spoke of infrastructure; shop owners
 * want to know who looks after the site. The heading itself stays, and so does any text edited
 * in the admin.
 */
return new class extends Migration
{
    private const TEXTS = [
        'banner_eyebrow' => [
            'Đối tác Kỹ thuật Website và Hạ tầng Doanh nghiệp tại Bắc Ninh',
            'Web làm xong vẫn có người lo',
        ],
        'banner_subtitle' => [
            'Không dừng lại ở việc làm xong rồi bàn giao. Chúng tôi xây dựng website chuẩn SEO kỹ thuật, tốc độ tải nhanh và đồng hành quản trị hạ tầng, bảo trì định kỳ để doanh nghiệp yên tâm khai thác khách hàng.',
            'Website đẹp, mở nhanh, làm đúng chuẩn Google. Bàn giao rồi chúng tôi vẫn lo tiếp: sao lưu, sửa lỗi, cập nhật nội dung, để anh chị yên tâm bán hàng.',
        ],
    ];

    public function up(): void
    {
        foreach (self::TEXTS as $column => [$old, $new]) {
            $this->change($column, $old, $new);
        }
    }

    public function down(): void
    {
        foreach (self::TEXTS as $column => [$old, $new]) {
            $this->change($column, $new, $old);
        }
    }

    private function change(string $column, string $from, string $to): void
    {
        DB::table('pages')->where('key', 'home')->where($column, $from)->update([$column => $to, 'updated_at' => now()]);
        Cache::forget(Page::cacheKey('home'));
    }
};
