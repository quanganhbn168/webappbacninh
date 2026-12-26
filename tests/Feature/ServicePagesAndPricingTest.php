<?php

namespace Tests\Feature;

use App\Domain\Pricing\ComparisonText;
use App\Filament\Resources\PricingPlans\Pages\CreatePricingPlan;
use App\Filament\Resources\PricingPlans\Pages\EditPricingPlan;
use App\Filament\Resources\PricingPlans\Pages\ListPricingPlans;
use App\Filament\Resources\Services\Pages\CreateService;
use App\Filament\Resources\Services\Pages\EditService;
use App\Models\PricingPlan;
use App\Models\Project;
use App\Models\Service;
use App\Models\ServiceGroup;
use App\Models\User;
use Database\Seeders\PricingPlanSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

/** Category → service → plans: where each one is shown, and what the admin changes. */
class ServicePagesAndPricingTest extends TestCase
{
    use DatabaseTransactions;

    private function admin(): User
    {
        return User::query()->whereHas('roles', fn ($query) => $query->where('name', 'super_admin'))->firstOrFail();
    }

    private function service(string $slug): Service
    {
        return Service::query()->where('slug', $slug)->firstOrFail();
    }

    private function plan(string $name): PricingPlan
    {
        return PricingPlan::query()->where('name', $name)->firstOrFail();
    }

    private function newService(array $fields = []): Service
    {
        $suffix = Str::lower(Str::random(8));

        return Service::query()->create($fields + ['title' => 'Dịch vụ '.$suffix, 'slug' => 'dv-'.$suffix, 'is_landing' => true, 'is_active' => true]);
    }

    /** What is between the header and the footer. */
    private function main(string $url): string
    {
        preg_match('#<main.*</main>#s', $this->get($url)->assertOk()->getContent(), $main);

        return $main[0];
    }

    /** @return array<string, array{0: string, 1: string}> title => address, price of the rows of services on a page */
    private function rows(string $html): array
    {
        preg_match_all('#<a class="price-line" href="([^"]+)">.*?price-line__title">(.*?)</strong>.*?price-line__price">(.*?)</span>#s', $html, $found, PREG_SET_ORDER);

        return collect($found)->mapWithKeys(fn (array $row): array => [html_entity_decode($row[2]) => [$row[1], html_entity_decode($row[3])]])->all();
    }

    /** @return array<int, string> the names of the plan cards of a page */
    private function cards(string $url): array
    {
        preg_match_all('#<article class="price-card.*?<h3>(.*?)</h3>#s', $this->main($url), $names);

        return array_map(html_entity_decode(...), $names[1]);
    }

    /** @return array<string, array<int, string>> The comparison as a visitor reads it, by the first column; a tick reads "Có". */
    private function comparison(string $url): array
    {
        if (! preg_match('#<table class="table compare-table".*?</table>#s', $this->main($url), $table)) {
            return [];
        }
        preg_match_all('#<tr>(.*?)</tr>#s', $table[0], $rows);

        return collect($rows[1])->mapWithKeys(function (string $row): array {
            preg_match_all('#<t[hd][^>]*>(.*?)</t[hd]>#s', $row, $cells);
            $texts = array_map(fn (string $cell): string => str_contains($cell, 'aria-label="Có"') ? 'Có' : html_entity_decode(trim(strip_tags($cell))), $cells[1]);

            return [str_replace('Nội dung', '', $texts[0]) => array_slice($texts, 1)];
        })->all();
    }

    private function sitemap(): string
    {
        Cache::forget('sitemap:v6');

        return $this->get('/sitemap.xml')->assertOk()->getContent();
    }

    public function test_software_crm_and_seo_have_their_own_pages_under_dich_vu(): void
    {
        // The button of the hero; the header menu links to the theme library on every page.
        $button = '<a class="btn btn-outline-light" href="'.route('themes.index').'">Xem kho giao diện</a>';
        foreach (['phan-mem', 'crm-booking', 'seo-quang-cao'] as $slug) {
            $service = $this->service($slug);

            $this->assertSame(url('/dich-vu/'.$slug), $service->url);
            $this->get($service->url)->assertOk()->assertSee($service->title)->assertSee('Câu hỏi thường gặp')->assertDontSee($button, false);
        }
        $this->get('/dich-vu/website-doanh-nghiep')->assertSee($button, false);
    }

    /** Where the old addresses lead is in OldAddressTest. */
    public function test_the_old_prefixes_only_redirect_and_an_unknown_slug_is_not_found(): void
    {
        foreach (['/thiet-ke-website', '/thiet-ke-website/website-doanh-nghiep', '/dich-vu-van-hanh', '/dich-vu/hosting-domain-email', '/hosting-domain-email', '/giai-phap', '/san-pham'] as $old) {
            $this->get($old)->assertStatus(301);
        }
        $this->get('/dich-vu/website-doanh-nghiep')->assertOk();
        $this->get('/dich-vu/khong-ton-tai')->assertNotFound();
        $this->get('/bang-gia/khong-co')->assertNotFound();
    }

    public function test_every_service_of_the_catalog_has_a_page_a_category_and_a_place_in_the_overview(): void
    {
        $overview = $this->main('/dich-vu');
        foreach (require database_path('data/service-catalog.php') as $category => $services) {
            foreach ($services as $slug => $name) {
                $service = $this->service($slug);
                $this->assertSame([$category, $name], [$service->group->slug, $service->name], $slug);
                $this->assertStringContainsString('href="'.$service->url.'"', $overview, $slug);
                $this->get($service->url)->assertOk();
            }
        }
    }

    public function test_a_category_page_lists_its_services_and_leads_back_to_all_of_them(): void
    {
        $category = ServiceGroup::query()->where('slug', 'thiet-ke-website')->firstOrFail();
        $this->assertSame(url('/dich-vu/thiet-ke-website'), $category->url);
        $this->assertStringContainsString('href="'.$category->url.'"', $this->main('/dich-vu'));

        $main = $this->main($category->url);
        $this->assertStringContainsString('<h1>Thiết kế website', $main);
        preg_match('#<section[^>]*id="dich-vu".*?</section>#s', $main, $list);
        $rows = $this->rows($list[0]);
        $this->assertSame($category->services()->active()->ordered()->get()->pluck('name')->all(), array_keys($rows));
        $this->assertSame([url('/dich-vu/website-noi-that'), 'Từ 10.000.000đ'], $rows['Website nội thất, xây dựng']);
        $this->assertSame('Liên hệ báo giá', $rows['Website bán hàng'][1]);

        // Home / Services / Category / Service.
        preg_match('#<nav[^>]*breadcrumb.*?</nav>#si', $this->main('/dich-vu/website-noi-that'), $crumbs);
        $this->assertStringContainsString('href="'.$category->url.'"', $crumbs[0]);
        $this->assertStringContainsString('<loc>'.$category->url.'</loc>', $this->sitemap());

        $category->update(['is_active' => false]);
        $this->get('/dich-vu/thiet-ke-website')->assertNotFound();
        $this->assertStringNotContainsString('<loc>'.$category->url.'</loc>', $this->sitemap());
    }

    public function test_a_category_of_one_service_leads_straight_to_it_and_an_empty_one_is_not_found(): void
    {
        $this->get('/dich-vu/thue-website')->assertStatus(302)->assertRedirect(url('/dich-vu/thue-website-tron-goi'));
        $this->assertStringNotContainsString('<loc>'.url('/dich-vu/thue-website').'</loc>', $this->sitemap());

        $empty = ServiceGroup::query()->create(['name' => 'Danh mục trống']);
        $this->get('/dich-vu/'.$empty->slug)->assertNotFound();
    }

    public function test_a_service_and_a_category_never_share_an_address(): void
    {
        $create = Livewire::actingAs($this->admin(), 'admin')->test(CreateService::class);
        foreach (['thiet-ke-website', 'hosting-domain-email', 'hosting'] as $taken) {
            $create->fillForm(['title' => 'Giữ chỗ', 'slug' => $taken, 'is_active' => true])->call('create')->assertHasFormErrors(['slug']);
        }

        $this->assertSame('hosting-2', ServiceGroup::query()->create(['name' => 'Hosting'])->slug);
    }

    public function test_a_service_sold_by_a_landing_page_opens_that_page_while_it_is_on(): void
    {
        $service = $this->service('landing-page-cho-sale');
        $this->assertSame(url('/landing/cho-sale'), $service->url);
        $this->get('/dich-vu/landing-page-cho-sale')->assertStatus(302)->assertRedirect(url('/landing/cho-sale'));

        $service->landingPage->update(['is_active' => false]);
        $this->get('/dich-vu/landing-page-cho-sale')->assertOk()->assertSee('Trọn gói cho sale');
        $this->assertSame(url('/dich-vu/landing-page-cho-sale'), $service->fresh()->url);
    }

    public function test_a_page_not_ready_for_google_says_so_and_stays_out_of_the_sitemap(): void
    {
        $service = $this->service('website-noi-that');
        $listed = function () use ($service): bool {
            $inSitemap = str_contains($this->sitemap(), '<loc>'.$service->url.'</loc>');
            $this->assertSame($inSitemap, ! str_contains($this->get($service->url)->assertOk()->getContent(), 'content="noindex, follow"'));

            return $inSitemap;
        };

        $this->assertTrue($listed());
        $service->update(['noindex' => true]);
        $this->assertFalse($listed());
    }

    public function test_a_website_page_offers_hosting_domain_and_email_with_their_prices(): void
    {
        $this->plan('SSL cao cấp')->update(['price' => '123.000đ']);

        preg_match('#<section[^>]*id="dich-vu-lien-quan".*?</section>#s', $this->main('/dich-vu/website-doanh-nghiep'), $section);
        $rows = $this->rows($section[0]);
        $this->assertSame(['Hosting', 'VPS', 'Tên miền', 'Email doanh nghiệp', 'Chứng chỉ SSL', 'Sao lưu dữ liệu'], array_keys($rows));
        $this->assertSame([url('/dich-vu/chung-chi-ssl'), 'Từ 123.000đ/năm'], $rows['Chứng chỉ SSL']);
        $this->assertSame([url('/dich-vu/vps'), 'Liên hệ báo giá'], $rows['VPS']);
    }

    public function test_the_price_page_lists_services_by_category_and_each_opens_its_own_plans(): void
    {
        $main = $this->main('/bang-gia');
        $this->get('/bang-gia')->assertSee('"@type":"FAQPage"', false);
        $this->assertStringNotContainsString('role="tab"', $main);
        $this->assertStringNotContainsString('class="price-card', $main);

        preg_match_all('#<section[^>]* id="([a-z-]+)">\s*<div class="container side-by-side">#', $main, $sections);
        $this->assertSame(array_keys(require database_path('data/service-catalog.php')), $sections[1]);

        $rows = $this->rows($main);
        $this->assertSame([url('/dich-vu/hosting').'#bang-gia', 'Từ 1.500.000đ/năm'], $rows['Hosting']);
        $this->assertSame([url('/landing/cho-sale').'#gia', '1.900.000đ năm đầu'], $rows['Landing page cho sale']);
        $this->assertSame([url('/dich-vu/vps'), 'Liên hệ báo giá'], $rows['VPS']);
        // A page that only borrows plans would repeat the prices of another row.
        $this->assertArrayNotHasKey('Website nội thất, xây dựng', $rows);

        foreach ($rows as $name => [$url]) {
            [$path, $anchor] = explode('#', $url.'#');
            $page = $this->main($path);
            if ($anchor !== '') {
                $this->assertStringContainsString('id="'.$anchor.'"', $page, $name);
            }
        }
        $this->assertSame(['Hosting Basic', 'Hosting Business', 'Hosting Pro'], $this->cards('/dich-vu/hosting'));
        $this->assertStringContainsString('<h2 class="h2">Bảng giá hosting</h2>', $this->main('/dich-vu/hosting'));
    }

    public function test_the_price_page_follows_the_categories_and_services_of_the_admin(): void
    {
        $category = ServiceGroup::query()->create(['name' => 'Danh mục kiểm thử', 'order' => 99]);
        $this->assertStringNotContainsString('Danh mục kiểm thử', $this->main('/bang-gia'));

        $service = $this->newService(['title' => 'Dịch vụ có giá', 'service_group_id' => $category->id]);
        $this->assertSame([$service->url, 'Liên hệ báo giá'], $this->rows($this->main('/bang-gia'))['Dịch vụ có giá']);

        PricingPlan::query()->create(['service_id' => $service->id, 'name' => 'Gói mới', 'price' => '7đ', 'is_active' => true]);
        $this->assertSame([$service->url.'#bang-gia', '7đ'], $this->rows($this->main('/bang-gia'))['Dịch vụ có giá']);
        $this->assertSame(['Gói mới'], $this->cards($service->url));

        $category->update(['is_active' => false]);
        $this->assertStringNotContainsString('Danh mục kiểm thử', $this->main('/bang-gia'));
    }

    public function test_every_plan_on_sale_belongs_to_a_service_and_has_a_card_there(): void
    {
        $plans = PricingPlan::query()->active()->with('service')->get();
        $this->assertNotEmpty($plans);
        foreach ($plans as $plan) {
            $this->assertNotNull($plan->service, $plan->name);
            [$url, $card] = explode('#', (string) $plan->detail_url);
            $this->assertSame(1, substr_count($this->main($url), 'id="'.$card.'"'), $plan->name);
        }
    }

    public function test_prices_edit_in_the_list_and_features_in_one_text_box(): void
    {
        $plan = $this->plan('Website Doanh nghiệp B2B');

        Livewire::actingAs($this->admin(), 'admin')->test(ListPricingPlans::class)
            ->assertCanSeeTableRecords([$plan])
            ->assertTableColumnExists('price')
            ->set('activeTab', 'ha-tang')->assertCanNotSeeTableRecords([$plan])
            ->set('activeTab', 'thiet-ke-website')->assertCanSeeTableRecords([$plan]);

        Livewire::actingAs($this->admin(), 'admin')->test(EditPricingPlan::class, ['record' => $plan->getRouteKey()])
            ->assertFormSet(['features' => implode("\n", $plan->features)])
            ->fillForm(['features' => "Hạng mục một\n\n  Hạng mục hai  \n"])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame(['Hạng mục một', 'Hạng mục hai'], $plan->fresh()->features);
    }

    public function test_the_table_an_ai_returns_is_read_whole(): void
    {
        $plans = $this->service('landing-page-cho-nhom-sale')->plans;
        [$ten, $thirty] = $plans->map(fn (PricingPlan $plan): string => 'p'.$plan->id)->all();
        $expected = [
            ['label' => 'Số trang', 'values' => [$ten => '10', $thirty => '30']],
            ['label' => 'Hỗ trợ đêm | cuối tuần', 'values' => [$ten => null, $thirty => 'Có']],
        ];

        $markdown = <<<'TEXT'
            Đây là bảng anh cần:

            ```markdown
            | So sánh | **Gói 10 trang theo khung** (20.000.000đ) | Gói 30 trang theo khung |
            |:---|:---:|---:|
            | Giá | 20 triệu | 54 triệu |
            | **Số trang** | 10 | 30 |
            | Hỗ trợ đêm \| cuối tuần | ❌ | ✅ |
            ```
            Anh có cần thêm dòng nào không?
            TEXT;
        $this->assertSame(['rows' => $expected, 'problems' => []], ComparisonText::read($markdown, $plans));

        // From Excel or a chat page: tabs, columns in another order, empty cells at the end.
        $sheet = "\tGói 30 trang theo khung\tGói 10 trang theo khung\nSố trang\t30\t10\nHỗ trợ đêm | cuối tuần\tx\t";
        $read = ComparisonText::read($sheet, $plans);
        $this->assertSame([], $read['problems']);
        $this->assertSame(['Số trang', 'Hỗ trợ đêm | cuối tuần'], array_column($read['rows'], 'label'));
        $this->assertEquals([$ten => '10', $thirty => '30'], $read['rows'][0]['values']);
        $this->assertEquals([$ten => null, $thirty => 'Có'], $read['rows'][1]['values']);

        // What goes out comes back the same.
        $this->assertSame($expected, ComparisonText::read(ComparisonText::write($plans, $expected), $plans)['rows']);

        foreach ([
            "| So sánh | Gói lạ |\n| Số trang | 10 |" => 'Gói lạ',
            "| So sánh | Gói 10 trang theo khung |\n| Số trang | 10 | 30 |" => 'nhiều ô hơn',
            "| So sánh | Gói 10 trang theo khung |\n| Bảo hành | [Hỏi lại] |" => 'HỎI LẠI',
            'Xin lỗi, tôi không làm được.' => 'Chưa thấy bảng',
        ] as $text => $problem) {
            $this->assertStringContainsString($problem, implode(' ', ComparisonText::read($text, $plans)['problems']), $text);
        }
    }

    public function test_an_admin_pastes_the_comparison_as_one_text(): void
    {
        $service = $this->newService();
        [$small, $large] = array_map(fn (string $name, string $price): PricingPlan => PricingPlan::query()->create([
            'service_id' => $service->id, 'name' => $name, 'price' => $price, 'features' => ['Hạng mục '.$name], 'is_active' => true,
        ]), ['Gói nhỏ', 'Gói lớn'], ['20.000.000đ', '54.000.000đ']);
        $this->assertSame([], $this->comparison($service->url));

        $request = ComparisonText::request($service->name, collect([$small, $large]), '');
        foreach (['Gói nhỏ: 20.000.000đ', '+ Hạng mục Gói lớn', '| So sánh | Gói nhỏ | Gói lớn |'] as $needed) {
            $this->assertStringContainsString($needed, $request);
        }

        $edit = fn () => Livewire::actingAs($this->admin(), 'admin')->test(EditService::class, ['record' => $service->getRouteKey()]);
        $edit()->fillForm(['comparison' => "| So sánh | Gói 12 trang |\n| Số trang | 12 |"])->call('save')->assertHasFormErrors(['comparison']);
        $this->assertSame([], $this->comparison($service->url));

        $edit()->fillForm(['comparison' => "| So sánh | Gói nhỏ | Gói lớn |\n|---|---|---|\n| Số trang | 10 | 30 |\n| Có người hỗ trợ | | có |"])->call('save')->assertHasNoFormErrors();
        // Opened again, it is the text to edit or to give to an AI once more.
        $edit()->assertFormSet(['comparison' => "| So sánh | Gói nhỏ | Gói lớn |\n| --- | --- | --- |\n| Số trang | 10 | 30 |\n| Có người hỗ trợ |  | Có |"]);

        $this->assertSame([
            '' => ['Gói nhỏ', 'Gói lớn'],
            'Giá' => ['20.000.000đ', '54.000.000đ'],
            'Số trang' => ['10', '30'],
            'Có người hỗ trợ' => ['—', 'Có'],
        ], $this->comparison($service->url));

        // The price is never typed twice, and a plan taken down leaves the table.
        $small->update(['price' => '21.000.000đ']);
        $this->assertSame(['21.000.000đ', '54.000.000đ'], $this->comparison($service->url)['Giá']);
        $small->update(['is_active' => false]);
        $this->assertSame([], $this->comparison($service->url));
    }

    public function test_a_plan_can_be_duplicated_hidden_from_the_list(): void
    {
        $plan = $this->plan('Website Doanh nghiệp B2B');

        Livewire::actingAs($this->admin(), 'admin')->test(ListPricingPlans::class)
            ->callTableAction('replicate', $plan);

        $copy = $this->plan($plan->name.' (bản sao)');
        $this->assertFalse($copy->is_active);
        $this->assertSame([$plan->price, $plan->service_id], [$copy->price, $copy->service_id]);
    }

    public function test_one_plan_typed_in_the_table_serves_several_services(): void
    {
        [$first, $second] = [$this->newService(), $this->newService()];
        $this->get($first->url)->assertOk()->assertSee('Liên hệ báo giá')->assertDontSee('class="price-card', false);

        $name = 'Gói thử '.Str::random(8);
        $create = Livewire::actingAs($this->admin(), 'admin')->test(CreatePricingPlan::class)
            ->fillForm(['name' => $name, 'price_prefix' => 'Từ', 'price' => '1.111.000đ', 'features' => 'Hạng mục A'])
            ->call('create')->assertHasFormErrors(['service_id']);
        $create->fillForm(['service_id' => $first->id])->call('create')->assertHasNoFormErrors();
        $plan = $this->plan($name);

        // The second service picks the same plan from its own form.
        $edit = fn (Service $service) => Livewire::actingAs($this->admin(), 'admin')->test(EditService::class, ['record' => $service->getRouteKey()]);
        $edit($second)->fillForm(['borrowed_plans' => [$plan->id]])->call('save')->assertHasNoFormErrors();
        $this->assertEqualsCanonicalizing([$first->id, $second->id], $plan->services()->pluck('services.id')->all());

        foreach (['1.111.000đ', '2.222.000đ'] as $price) {
            $plan->update(['price' => $price]);
            foreach ([$first, $second] as $service) {
                $this->assertSame('Từ '.$price, $service->fresh()->price_label);
                $this->get($service->url)->assertSee($name)->assertSee('Hạng mục A')->assertSee($price);
            }
        }
        $this->assertSame($first->url.'#goi-'.$plan->id, $plan->fresh()->detail_url);

        // Saving either form never takes a plan off the service it belongs to.
        $edit($first)->fillForm(['borrowed_plans' => []])->call('save')->assertHasNoFormErrors();
        $this->assertEqualsCanonicalizing([$first->id, $second->id], $plan->services()->pluck('services.id')->all());
        Livewire::actingAs($this->admin(), 'admin')->test(EditPricingPlan::class, ['record' => $plan->getRouteKey()])
            ->fillForm(['services' => []])->call('save')->assertHasNoFormErrors();
        $this->assertSame([$first->id], $plan->services()->pluck('services.id')->all());

        // Moved to another service, it leaves the old one.
        $plan->fresh()->update(['service_id' => $second->id]);
        $this->assertSame([$second->id], $plan->services()->pluck('services.id')->all());
        $this->get($first->url)->assertOk()->assertDontSee($name);
    }

    public function test_deleting_a_service_keeps_its_plans_for_the_others(): void
    {
        [$service, $other] = [$this->newService(), $this->newService()];
        $plan = PricingPlan::query()->create(['service_id' => $service->id, 'name' => 'Gói dùng chung', 'price' => '1đ', 'is_active' => true]);
        $plan->services()->attach($other);

        $service->delete();

        $this->assertNotNull($plan->fresh());
        $this->assertSame([$other->id], $plan->services()->pluck('services.id')->all());
        $this->assertSame(['Gói dùng chung'], $this->cards($other->url));
    }

    public function test_the_website_and_landing_services_start_with_their_plans(): void
    {
        $landing = $this->service('landing-page');
        $business = $this->service('website-doanh-nghiep');
        PricingPlan::query()->get()->each->update(['service_id' => null]);
        $landing->pricingPlans()->detach();
        $business->pricingPlans()->detach();

        (new PricingPlanSeeder)->assign();
        (new PricingPlanSeeder)->assign();

        $this->assertSame(['Theo khung có sẵn', 'Gói 10 trang theo khung', 'Gói 30 trang theo khung', 'Thiết kế riêng'], $landing->plans()->pluck('name')->all());
        $this->assertSame(['Website Doanh nghiệp B2B', 'Website Cao cấp / Hệ thống'], $business->plans()->pluck('name')->all());
        // Read as a visitor does: the small "Từ" and "/trang" are separate elements beside the number.
        $this->get($landing->url)->assertSeeText('3.000.000đ/trang')->assertSeeText('20.000.000đ')->assertSeeText('54.000.000đ')->assertSeeText('Từ 3.500.000đ/trang');
    }

    public function test_every_price_is_one_starting_point_so_no_budget_falls_between_two_plans(): void
    {
        $prices = PricingPlan::query()->active()->pluck('price', 'name');
        $this->assertNotEmpty($prices);
        foreach ($prices as $name => $price) {
            $this->assertDoesNotMatchRegularExpression('/\d.*(?:–|-|đến).*\d/u', $price, $name);
        }
    }

    public function test_the_rental_page_shows_the_price_of_the_price_table(): void
    {
        $service = $this->service('thue-website-tron-goi');

        $this->assertSame('Từ 1.500.000đ/tháng', $service->price_label);
        $this->get($service->url)->assertOk()->assertSee('Từ 1.500.000đ/tháng');
    }

    public function test_the_comparison_shows_each_plan_its_own_column(): void
    {
        $table = $this->comparison('/dich-vu/website-doanh-nghiep');

        $this->assertSame(
            ['Website Doanh nghiệp B2B' => 'Doanh nghiệp vừa và nhỏ', 'Website Cao cấp / Hệ thống' => 'Nghiệp vụ riêng'],
            array_combine($table[''], $table['Hợp với']),
        );
        $this->assertSame(['Theo gói', 'Có'], $table['Tính năng nâng cao']);
    }

    public function test_a_project_cost_shows_on_its_page_and_card_and_is_hidden_when_empty(): void
    {
        $project = Project::query()->active()->firstOrFail();

        $project->update(['cost' => 'Từ 25 triệu']);
        $this->get($project->url)->assertOk()->assertSee('Chi phí tham khảo')->assertSee('Từ 25 triệu');
        $this->get(route('projects.index'))->assertOk()->assertSee('Từ 25 triệu');

        $project->update(['cost' => null]);
        $this->get($project->url)->assertOk()->assertDontSee('Chi phí tham khảo');
    }
}
