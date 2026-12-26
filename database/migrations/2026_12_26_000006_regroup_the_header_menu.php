<?php

use App\Domain\Navigation\DefaultMenus;
use App\Models\Menu;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Arr;

/**
 * The header menu lists every service by what the visitor wants done, the new industries and the
 * price tables. A list the admin has changed, that is, whose links are not exactly the ones shipped
 * before, is left alone. A new install gets the menu from its seeder.
 */
return new class extends Migration
{
    private const SHIPPED = [
        '/dich-vu' => [
            '/dich-vu/hosting-bao-tri-website', '/dich-vu/website-doanh-nghiep', '/dich-vu/thue-website-tron-goi',
            '/landing/cho-sale', '/landing/cho-nhom-sale',
        ],
        '/kho-giao-dien' => [
            '/kho-giao-dien', '/lien-he', '/dich-vu/website-doanh-nghiep',
            '/mau-website/du-lich', '/mau-website/dien-gia-dung', '/mau-website/giao-duc', '/mau-website/may-moc-thiet-bi', '/mau-website/nha-hang',
            '/mau-website/noi-that', '/mau-website/san-xuat', '/mau-website/spa', '/mau-website/thuong-mai',
        ],
        '/bang-gia' => [],
    ];

    public function up(): void
    {
        $menu = Menu::query()->where('location', Menu::HEADER)->first();
        $new = collect(DefaultMenus::definitions()[Menu::HEADER]['items'])->keyBy('url');

        foreach ($menu ? self::SHIPPED : [] as $url => $shipped) {
            $item = $menu->allItems()->whereNull('parent_id')->where('url', $url)->first();
            if (! $item || $item->children()->orderBy('position')->pluck('url')->all() !== $shipped) {
                continue;
            }

            $item->children()->get()->each->delete();
            foreach ($new[$url]['children'] as $position => $child) {
                $menu->allItems()->create(Arr::except($child, 'children') + ['parent_id' => $item->id, 'position' => $position, 'is_active' => true]);
            }
        }
    }

    /** The links stay: they all lead to pages that exist without this migration's code, except the price tables. */
    public function down(): void
    {
        Menu::query()->where('location', Menu::HEADER)->first()
            ?->allItems()->where('url', 'like', '/bang-gia/%')->get()->each->delete();
    }
};
