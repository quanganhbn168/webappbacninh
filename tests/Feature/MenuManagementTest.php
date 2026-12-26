<?php

namespace Tests\Feature;

use App\Domain\Navigation\Actions\BuildMenuTree;
use App\Domain\Navigation\Actions\ConnectMenuItems;
use App\Domain\Navigation\DefaultMenus;
use App\Filament\Resources\Menus\Pages\ManageMenus;
use App\Models\LandingPage;
use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\PostCategory;
use App\Models\Service;
use App\Models\ServiceGroup;
use App\Models\TemplateCategory;
use App\Models\User;
use App\Settings\WebsiteSettings;
use Awcodes\Curator\Models\Media;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Livewire\Livewire;
use Tests\TestCase;

class MenuManagementTest extends TestCase
{
    use DatabaseTransactions;

    public function test_header_and_footer_render_the_menus_from_the_database(): void
    {
        $this->get(route('about'))->assertOk()
            ->assertSee('id="site-nav"', false)
            ->assertSee('<h2>Về chúng tôi</h2>', false)
            ->assertSee('href="/hop-tac-agency"', false);
    }

    public function test_the_header_has_six_entries_and_the_tools_are_also_in_the_footer(): void
    {
        $html = $this->get(route('about'))->assertOk()->getContent();
        $header = substr($html, (int) strpos($html, '<header class="site-header">'), (int) strpos($html, '</header>'));

        preg_match_all('#<span class="site-nav__text">([^<]+)</span>#', $header, $entries);
        $this->assertSame(['Dịch vụ', 'Kho giao diện', 'Dự án', 'Bảng giá', 'Kiến thức', 'Công cụ'], $entries[1]);
        $this->assertStringContainsString('Kiểm tra web miễn phí', $header);
        $this->assertStringContainsString('href="/cong-cu"', $header);
        $this->assertStringContainsString('href="/cong-cu"', substr($html, (int) strpos($html, '<footer')));
    }

    public function test_current_page_and_its_parent_are_marked_active(): void
    {
        $html = $this->get('/du-an')->assertOk()->getContent();

        $this->assertMatchesRegularExpression('#class="nav-link active" href="/du-an"\s+aria-current="page"#', $html);
        $this->assertDoesNotMatchRegularExpression('#class="nav-link active" href="/bang-gia"#', $html);
    }

    /** "Kho giao diện" also links to the B2B service page, but only "Dịch vụ" owns that address. */
    public function test_only_one_top_level_entry_is_active_when_two_menus_link_to_the_page(): void
    {
        $html = $this->get('/dich-vu/website-doanh-nghiep')->assertOk()->getContent();

        preg_match_all('#class="nav-link active" href="([^"]+)"#', $html, $active);
        $this->assertSame(['/dich-vu'], $active[1]);
    }

    public function test_the_section_of_the_page_wins_over_an_earlier_menu_that_links_to_it(): void
    {
        $menu = [
            ['url' => '/kho-giao-dien', 'children' => [['url' => '/dich-vu/a', 'children' => []]]],
            ['url' => '/dich-vu', 'children' => [['url' => '/dich-vu/a', 'children' => []]]],
        ];

        $this->assertSame(1, BuildMenuTree::activeIndex($menu, '/dich-vu/a'));
        $this->assertSame(0, BuildMenuTree::activeIndex($menu, '/kho-giao-dien'));
        $this->assertNull(BuildMenuTree::activeIndex($menu, '/lien-he'));
    }

    /** A project, an article or a price table lights up its section, whether or not the menu links to it. */
    public function test_a_page_under_a_section_marks_that_section(): void
    {
        $menu = [
            ['url' => '/', 'children' => []],
            ['url' => '/du-an', 'children' => []],
            ['url' => 'https://noi-khac.vn/bang-gia', 'children' => []],
        ];

        $this->assertSame(1, BuildMenuTree::activeIndex($menu, '/du-an/hg-trip'));
        $this->assertNull(BuildMenuTree::activeIndex($menu, '/du-an-khac'));
        $this->assertNull(BuildMenuTree::activeIndex($menu, '/bang-gia/thiet-ke-website'));

        $html = $this->get('/dich-vu/ha-tang')->assertOk()->getContent();
        $this->assertMatchesRegularExpression('#class="nav-link active" href="/dich-vu"\s+aria-current="true"#', $html);
    }

    public function test_every_link_of_the_header_menu_opens_a_page(): void
    {
        $urls = collect(DefaultMenus::definitions()[Menu::HEADER]['items'])->flatMap(fn (array $item): array => [$item, ...($item['children'] ?? [])])->pluck('url')->unique();

        $this->assertGreaterThan(30, $urls->count());
        foreach ($urls as $url) {
            $this->assertSame(200, $this->get($url)->getStatusCode(), $url);
        }
    }

    public function test_regrouping_the_menu_leaves_a_list_the_admin_changed_alone(): void
    {
        $menu = Menu::query()->where('location', Menu::HEADER)->firstOrFail();
        $services = $menu->allItems()->whereNull('parent_id')->where('url', '/dich-vu')->firstOrFail();
        $prices = $menu->allItems()->whereNull('parent_id')->where('url', '/bang-gia')->firstOrFail();
        $shipped = ['/dich-vu/hosting-bao-tri-website', '/dich-vu/website-doanh-nghiep', '/dich-vu/thue-website-tron-goi', '/landing/cho-sale', '/landing/cho-nhom-sale'];
        $put = function (array $urls) use ($menu, $services): void {
            $services->children()->get()->each->delete();
            foreach ($urls as $position => $url) {
                $menu->allItems()->create(['parent_id' => $services->id, 'title' => 'Cũ', 'url' => $url, 'position' => $position]);
            }
        };
        $migration = require database_path('migrations/2026_12_26_000006_regroup_the_header_menu.php');

        $put([...$shipped, '/lien-he']);
        $prices->children()->get()->each->delete();
        $migration->up();
        $this->assertSame([...$shipped, '/lien-he'], $services->children()->orderBy('position')->pluck('url')->all());
        $this->assertSame(7, $prices->children()->count());

        $put($shipped);
        $migration->up();
        $this->assertSame(['Thiết kế website', 'Landing page', 'Hosting, tên miền, email', 'Thuê và chăm sóc website', 'SEO và quảng cáo', 'Phần mềm'], $services->children()->orderBy('position')->pluck('column_title')->unique()->values()->all());
    }

    public function test_the_footer_lists_every_category_of_services(): void
    {
        $links = array_column(app(BuildMenuTree::class)->execute(Menu::FOOTER_SERVICES), 'url', 'title');

        $this->assertSame([
            'Thiết kế website' => '/dich-vu/thiet-ke-website',
            // One service in it: straight to that service.
            'Thuê website' => '/dich-vu/thue-website-tron-goi',
            'Thiết kế landing page' => '/dich-vu/thiet-ke-landing-page',
            'Hosting, tên miền, email' => '/dich-vu/ha-tang',
            'Chăm sóc website' => '/dich-vu/cham-soc-website',
            'Phần mềm' => '/dich-vu/phan-mem-doanh-nghiep',
            'SEO và quảng cáo' => '/dich-vu/seo-va-quang-cao',
        ], $links);
        foreach ($links as $url) {
            $this->get($url)->assertOk();
        }
    }

    /** Nothing in the shipped menus is a copy of a service or category. */
    public function test_shipped_items_are_tied_to_what_they_link_to(): void
    {
        $loose = MenuItem::query()->whereNull('target_type')
            ->where(fn ($query) => $query->where('url', 'like', '/dich-vu/%')->orWhere('url', 'like', '/bang-gia#%')->orWhere('url', 'like', '/landing/%')->orWhere('url', 'like', '/mau-website/%'))->pluck('url')->all();

        $this->assertSame([], $loose);
    }

    public function test_menus_follow_a_service_and_a_category(): void
    {
        $service = Service::query()->where('slug', 'hosting')->firstOrFail();
        $category = ServiceGroup::query()->where('slug', 'cham-soc-website')->firstOrFail();
        $spa = Service::query()->where('slug', 'website-spa')->firstOrFail();
        $header = fn (): array => $this->flat(Menu::HEADER);

        $this->assertSame('/dich-vu/hosting', $header()['Hosting']);

        $service->update(['card_title' => 'Hosting tốc độ cao', 'slug' => 'hosting-toc-do-cao']);
        $category->update(['name' => 'Quản trị website']);
        $this->assertArrayNotHasKey('Hosting', $header());
        $this->assertSame('/dich-vu/hosting-toc-do-cao', $header()['Hosting tốc độ cao']);
        $this->assertSame('/bang-gia#cham-soc-website', $header()['Giá quản trị website']);
        $this->assertSame('/dich-vu/cham-soc-website', $this->flat(Menu::FOOTER_SERVICES)['Quản trị website']);

        // A name typed by the editor stays; the item still goes away with its service.
        $spa->update(['card_title' => 'Tên khác']);
        $this->assertArrayHasKey('Website Spa', $this->flat(Menu::FOOTER_PRODUCTS));
        $spa->update(['is_active' => false]);
        $this->assertArrayNotHasKey('Website Spa', $this->flat(Menu::FOOTER_PRODUCTS));
        $this->assertArrayNotHasKey('Tên khác', $header());

        $category->update(['is_active' => false]);
        $this->assertArrayNotHasKey('Quản trị website', $this->flat(Menu::FOOTER_SERVICES));
        $this->assertArrayNotHasKey('Giá quản trị website', $header());

        $service->delete();
        $this->assertArrayNotHasKey('Hosting tốc độ cao', $header());
        // Not even as a nameless link to the page that is gone.
        $this->assertNotContains('/dich-vu/hosting', $header());
        $this->assertArrayNotHasKey('', $header());
        $this->actingAs($this->admin(), 'admin')->get('/admin/menus')->assertOk()
            ->assertSee('Không hiện: dịch vụ đã xóa')->assertSee('Không hiện: dịch vụ đang tắt')->assertSee('Không hiện: danh mục đang tắt');
    }

    public function test_menus_follow_an_industry_until_its_last_design_is_hidden(): void
    {
        $industry = TemplateCategory::query()->where('slug', 'spa')->firstOrFail();
        $industry->update(['name' => 'Spa và thẩm mỹ']);
        $this->assertSame('/mau-website/spa', $this->flat(Menu::HEADER)['Spa và thẩm mỹ']);

        $industry->templates()->get()->each->update(['is_active' => false]);
        $this->assertArrayNotHasKey('Spa và thẩm mỹ', $this->flat(Menu::HEADER));
    }

    public function test_menus_follow_a_category_of_articles(): void
    {
        $category = PostCategory::query()->where('is_active', true)->firstOrFail();
        Menu::query()->where('location', Menu::FOOTER_ABOUT)->firstOrFail()->allItems()
            ->create(['title' => $category->name, 'url' => '/'.$category->slug, 'position' => 50]);
        app(ConnectMenuItems::class)->execute();

        $category->update(['name' => 'Chuyên mục đổi tên']);
        $this->assertSame('/'.$category->slug, $this->flat(Menu::FOOTER_ABOUT)['Chuyên mục đổi tên']);
        $category->update(['is_active' => false]);
        $this->assertArrayNotHasKey('Chuyên mục đổi tên', $this->flat(Menu::FOOTER_ABOUT));
    }

    /** "Kho giao diện" lists a link to the contact page, which is not a part of the catalog. */
    public function test_the_contact_page_marks_no_section_of_the_header(): void
    {
        $this->assertContains('/lien-he', $this->flat(Menu::HEADER));

        $this->assertSame(0, preg_match_all('#class="nav-link active"#', $this->get('/lien-he')->assertOk()->getContent()));
        // A page that only a list leads to still marks the section of that list.
        $this->assertMatchesRegularExpression('#class="nav-link active" href="/dich-vu"#', $this->get('/landing/cho-sale')->assertOk()->getContent());
    }

    /** A service sold by a landing page has the address of that page, which can change too. */
    public function test_menus_follow_the_landing_page_of_a_service(): void
    {
        $this->assertSame('/landing/cho-sale', $this->flat(Menu::HEADER)['Landing page cho sale']);

        LandingPage::query()->where('slug', 'cho-sale')->firstOrFail()->update(['slug' => 'cho-nhan-vien-sale']);
        $this->assertSame('/landing/cho-nhan-vien-sale', $this->flat(Menu::HEADER)['Landing page cho sale']);
    }

    public function test_builder_ties_a_picked_service_and_keeps_a_name_of_its_own(): void
    {
        $page = Livewire::actingAs($this->admin(), 'admin')->test(ManageMenus::class)->call('switchTo', Menu::FOOTER_ABOUT);
        $vps = collect($page->instance()->sources['services']['links'])->search(fn (array $link): bool => $link['url'] === '/dich-vu/vps');
        $rent = collect($page->instance()->sources['categories']['links'])->search(fn (array $link): bool => $link['title'] === 'Thuê website');
        $count = count($page->get('items'));

        $page->set('picked', ['services:'.$vps, 'categories:'.$rent])->call('addPicked')
            ->call('edit', $page->get('items')[$count]['key'])->assertSee('Để trống thì lấy tên dịch vụ')
            ->set('items.'.($count + 1).'.title', 'Thuê web theo tháng')
            ->call('save')->assertHasNoErrors();

        [$item, $named] = Menu::query()->where('location', Menu::FOOTER_ABOUT)->firstOrFail()->items()->get()->slice($count)->values()->all();
        $this->assertSame(['service', Service::query()->where('slug', 'vps')->value('id'), null], [$item->target_type, $item->target_id, $item->title]);
        $this->assertSame(['category', 'Thuê web theo tháng'], [$named->target_type, $named->title]);

        // Saving again keeps the tie, and clearing the name goes back to the one of the category.
        $page->set('items.'.($count + 1).'.title', '')->call('save')->assertHasNoErrors();
        $this->assertSame(['category', null], [$named->refresh()->target_type, $named->title]);

        // A typed link still needs a name.
        $page->set('items.0.title', '')->call('save')->assertHasErrors('items.0.title');
    }

    public function test_the_update_leaves_a_footer_column_the_admin_changed_alone(): void
    {
        $footer = Menu::query()->where('location', Menu::FOOTER_SERVICES)->firstOrFail();
        $migration = require database_path('migrations/2026_12_26_000011_connect_menus_to_services.php');
        $shipped = (new \ReflectionClassConstant($migration, 'SHIPPED'))->getValue();
        $put = function (array $links) use ($footer): void {
            $footer->allItems()->get()->each->delete();
            foreach (array_keys($links) as $position => $title) {
                $footer->allItems()->create(['title' => $title, 'url' => $links[$title], 'position' => $position]);
            }
        };

        $put($shipped + ['Tuyển dụng' => '/lien-he']);
        $migration->listCategoriesInFooter();
        $this->assertSame([...array_keys($shipped), 'Tuyển dụng'], $footer->items()->pluck('title')->all());

        $put($shipped);
        $migration->listCategoriesInFooter();
        $this->assertCount(7, $footer->items()->get());

        app(ConnectMenuItems::class)->execute();
        $this->assertSame([null], $footer->items()->pluck('title')->unique()->all());
        $this->assertSame(['category'], $footer->items()->pluck('target_type')->unique()->all());
    }

    /** @return array<string, string> title => address, sub-items included */
    private function flat(string $location): array
    {
        return collect(app(BuildMenuTree::class)->execute($location))->flatMap(fn (array $item): array => [$item, ...$item['children']])->pluck('url', 'title')->all();
    }

    /** The bar is night: the logo made for it is used as it is, any other is turned white. */
    public function test_the_brand_uses_the_logo_for_dark_backgrounds(): void
    {
        $settings = app(WebsiteSettings::class);
        $settings->logo_wide_media_id = Media::query()->firstOrFail()->id;
        $settings->logo_white_media_id = null;
        $settings->save();
        app()->forgetInstance('site.settings');
        $this->get('/')->assertSee('class="brand brand--whiten"', false);

        $settings->logo_white_media_id = $settings->logo_wide_media_id;
        $settings->save();
        app()->forgetInstance('site.settings');
        $this->get('/')->assertSee('class="brand"', false)->assertDontSee('brand--whiten', false);
    }

    public function test_menu_edited_in_the_admin_updates_the_site_immediately(): void
    {
        $menu = Menu::query()->where('location', Menu::HEADER)->firstOrFail();
        $this->get('/')->assertDontSee('Tuyển dụng gấp');

        $item = $menu->items()->firstOrFail();
        $item->update(['title' => 'Tuyển dụng gấp']);
        $this->get('/')->assertSee('Tuyển dụng gấp');

        $menu->allItems()->create(['title' => 'Mục mới', 'url' => '/moi', 'parent_id' => $item->id, 'icon' => 'star']);
        $this->get('/')->assertSee('Mục mới')->assertSee('M11.525 2.295', false);

        $menu->update(['is_active' => false]);
        $this->get('/')->assertDontSee('Tuyển dụng gấp');
    }

    public function test_a_mega_menu_groups_its_links_into_columns_with_icons_descriptions_and_badges(): void
    {
        $menu = Menu::query()->where('location', Menu::HEADER)->firstOrFail();
        $parent = $menu->allItems()->create(['title' => 'Mục mega', 'url' => '/mega', 'position' => 99, 'is_mega' => true, 'badge' => 'Hot']);
        $menu->allItems()->create(['parent_id' => $parent->id, 'title' => 'Theo mẫu', 'url' => '/theo-mau', 'icon' => 'star', 'column_title' => 'Cột hình thức', 'description' => 'Mô tả dòng nhỏ', 'badge' => 'Nhanh', 'position' => 0]);
        $menu->allItems()->create(['parent_id' => $parent->id, 'title' => 'Ngành thử', 'url' => '/mau-website/thu', 'column_title' => 'Cột ngành', 'position' => 1]);

        $html = $this->get('/')->assertOk()
            ->assertSee('site-nav__dropdown--mega', false)
            ->assertSeeInOrder(['Mục mega', 'Hot', 'Cột hình thức', 'Theo mẫu', 'Nhanh', 'Mô tả dòng nhỏ', 'Cột ngành', 'Ngành thử'])
            ->getContent();

        // Only the column whose links have descriptions is drawn as the described one.
        $this->assertSame(1, preg_match_all('/site-mega__column--described[^>]*>\s*<p class="site-mega__heading">Cột hình thức/', $html));
        $this->assertSame(0, preg_match_all('/site-mega__column--described[^>]*>\s*<p class="site-mega__heading">Cột ngành/', $html));
    }

    public function test_builder_saves_the_mega_menu_fields(): void
    {
        $page = Livewire::actingAs($this->admin(), 'admin')->test(ManageMenus::class);
        $items = $page->get('items');
        $index = collect($items)->search(fn (array $item): bool => $item['children'] !== []);

        $page->set("items.$index.is_mega", true)->set("items.$index.badge", 'Mới')
            ->set("items.$index.children.0.column_title", 'Cột thử')
            ->set("items.$index.children.0.description", 'Mô tả thử')
            ->call('save')->assertHasNoErrors();

        $parent = Menu::query()->where('location', Menu::HEADER)->firstOrFail()->allItems()->findOrFail($items[$index]['id']);
        $this->assertTrue($parent->is_mega);
        $this->assertSame('Mới', $parent->badge);
        $this->assertSame(['Cột thử', 'Mô tả thử'], [$parent->children()->first()->column_title, $parent->children()->first()->description]);
        $this->assertArrayHasKey('industries', $page->instance()->sources);
    }

    public function test_admin_can_open_and_save_a_menu(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin, 'admin')->get('/admin/menus')->assertOk()->assertSee('Footer – cột 3')->assertSee('Thêm trang có sẵn');
        $this->actingAs($admin, 'admin')->get('/admin/menus?menu='.Menu::FOOTER_ABOUT)->assertOk();

        Livewire::actingAs($admin, 'admin')->test(ManageMenus::class)
            ->call('switchTo', Menu::FOOTER_ABOUT)
            ->set('name', 'Công ty')
            ->call('save')
            ->assertHasNoErrors();

        $this->get('/')->assertSee('<h2>Công ty</h2>', false);
    }

    public function test_builder_adds_pages_nests_reorders_and_removes_items(): void
    {
        $page = Livewire::actingAs($this->admin(), 'admin')->test(ManageMenus::class);
        $items = $page->get('items');
        $count = count($items);

        // Add the "Bảng giá" fixed page and a custom link from the left panel.
        $pricing = collect($page->instance()->sources['pages']['links'])->search(fn (array $link): bool => $link['url'] === '/bang-gia');
        $page->set('picked', ['pages:'.$pricing])->call('addPicked')
            ->set('customTitle', 'Gọi ngay')->set('customUrl', 'tel:0900000000')->call('addCustom')
            ->assertSet('dirty', true);

        $items = $page->get('items');
        $this->assertCount($count + 2, $items);
        $added = $items[$count];
        $this->assertSame(['Bảng giá', '/bang-gia'], [$added['title'], $added['url']]);

        // Nest the new item under the one above it, then move the custom link to the top.
        $page->call('indent', $added['key']);
        $items = $page->get('items');
        $this->assertSame('Bảng giá', last($items[$count - 1]['children'])['title']);

        $keys = array_column($items, 'key');
        $custom = array_pop($keys);
        $page->call('reorder', [$custom, ...$keys], null)->call('save')->assertHasNoErrors()->assertSet('dirty', false);

        $menu = Menu::query()->where('location', Menu::HEADER)->firstOrFail();
        $this->assertSame('Gọi ngay', $menu->items()->first()->title);
        $this->assertTrue($menu->allItems()->where('url', '/bang-gia')->whereNotNull('parent_id')->exists());

        // Removing the custom link deletes it on save.
        $first = $page->get('items')[0]['key'];
        $page->call('remove', $first)->call('save');
        $this->assertFalse($menu->allItems()->where('title', 'Gọi ngay')->exists());
    }

    public function test_invalid_links_are_refused_and_footer_columns_stay_flat(): void
    {
        $page = Livewire::actingAs($this->admin(), 'admin')->test(ManageMenus::class)
            ->set('customTitle', 'Sai')->set('customUrl', 'javascript:alert(1)')->call('addCustom')
            ->assertHasErrors('customUrl');

        $page->set('items.0.url', 'khong-co-gach')->call('save')->assertHasErrors('items.0.url');

        $page->call('switchTo', Menu::FOOTER_SERVICES);
        $second = $page->get('items')[1]['key'];
        $page->call('indent', $second);
        $this->assertSame([], $page->get('items')[0]['children']);
    }

    public function test_removing_discarding_and_switching_ask_first_in_a_filament_window(): void
    {
        $page = Livewire::actingAs($this->admin(), 'admin')->test(ManageMenus::class)->assertDontSee('wire:confirm', false);
        $items = $page->get('items');
        $parent = collect($items)->first(fn (array $item): bool => $item['children'] !== []);

        // Asking alone changes nothing.
        $page->mountAction('removeItem', ['key' => $parent['key']])
            ->assertMountedActionModalSee('Xóa mục này cùng '.count($parent['children']).' menu con?')
            ->assertCount('items', count($items))
            ->callMountedAction()
            ->assertCount('items', count($items) - 1)
            ->assertSet('dirty', true);

        // With unsaved changes another menu opens only after the confirmation.
        $page->call('openMenu', Menu::FOOTER_ABOUT)
            ->assertSet('location', Menu::HEADER)
            ->assertActionMounted('switchMenu')
            ->unmountAction()
            ->call('openMenu', Menu::HEADER)
            ->assertSet('dirty', true);

        $page->mountAction('discard')->callMountedAction()->assertCount('items', count($items))->assertSet('dirty', false)
            // Nothing to lose: it switches at once.
            ->call('openMenu', Menu::FOOTER_ABOUT)->assertSet('location', Menu::FOOTER_ABOUT);
    }

    private function admin(): User
    {
        return User::query()->whereHas('roles', fn ($query) => $query->where('name', 'super_admin'))->firstOrFail();
    }
}
