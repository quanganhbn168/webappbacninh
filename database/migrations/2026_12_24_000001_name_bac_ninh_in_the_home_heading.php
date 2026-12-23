<?php

use App\Models\Page;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * People find the home page by searching for website design in Bắc Ninh, and its heading did not
 * name the place. Only the old heading is changed: one edited in the admin stays.
 */
return new class extends Migration
{
    private const OLD = 'Thiết kế Website Doanh nghiệp & Vận hành Hạ tầng Trọn gói';

    private const NEW = 'Thiết kế website tại Bắc Ninh cho doanh nghiệp, vận hành trọn gói';

    public function up(): void
    {
        $this->change(self::OLD, self::NEW);
    }

    public function down(): void
    {
        $this->change(self::NEW, self::OLD);
    }

    private function change(string $from, string $to): void
    {
        DB::table('pages')->where('key', 'home')->where('banner_title', $from)->update(['banner_title' => $to, 'updated_at' => now()]);
        Cache::forget(Page::cacheKey('home'));
    }
};
