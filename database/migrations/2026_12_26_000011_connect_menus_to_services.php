<?php

use App\Domain\Navigation\Actions\ConnectMenuItems;
use App\Domain\Navigation\DefaultMenus;
use App\Domain\Navigation\MenuTargets;
use App\Models\Menu;
use App\Models\MenuItem;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Menu items used to be copies of a name and an address, so they went stale when a service or a
 * category changed. They now point at it; an empty title means "the name of the target". The first
 * footer column, still the services of last month, becomes the list of categories.
 */
return new class extends Migration
{
    /** The footer column as shipped; one the admin changed is left alone. */
    private const SHIPPED = [
        'Thiết kế Website' => '/dich-vu/website-doanh-nghiep',
        'Phần mềm doanh nghiệp' => '/dich-vu/phan-mem',
        'CRM & Booking' => '/dich-vu/crm-booking',
        'SEO & Nội dung' => '/dich-vu/seo-quang-cao',
        'Quảng cáo & Tracking' => '/dich-vu/seo-quang-cao',
        'Chăm sóc & Vận hành' => '/dich-vu/hosting-bao-tri-website',
    ];

    public function up(): void
    {
        Schema::table('menu_items', function (Blueprint $table): void {
            $table->string('title')->nullable()->change();
            $table->string('target_type', 20)->nullable()->after('url');
            $table->unsignedBigInteger('target_id')->nullable()->after('target_type');
        });

        $this->listCategoriesInFooter();
        app(ConnectMenuItems::class)->execute();
    }

    public function down(): void
    {
        $targets = app(MenuTargets::class)->all();
        MenuItem::query()->whereNull('title')->get()
            ->each(fn (MenuItem $item) => $item->update(['title' => $targets[$item->target_type][$item->target_id]['title'] ?? 'Chưa đặt tên']));

        Schema::table('menu_items', function (Blueprint $table): void {
            $table->dropColumn(['target_type', 'target_id']);
            $table->string('title')->nullable(false)->change();
        });
    }

    public function listCategoriesInFooter(): void
    {
        $footer = Menu::query()->where('location', Menu::FOOTER_SERVICES)->first();
        if (! $footer || $footer->items()->get()->pluck('url', 'title')->all() !== self::SHIPPED) {
            return;
        }

        $footer->allItems()->get()->each->delete();
        foreach (DefaultMenus::definitions()[Menu::FOOTER_SERVICES]['items'] as $position => $item) {
            $footer->allItems()->create($item + ['position' => $position, 'is_active' => true]);
        }
    }
};
