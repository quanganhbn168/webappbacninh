<?php

namespace Tests\Feature;

use App\Domain\Pricing\ComparisonText;
use App\Filament\Resources\PricingGroups\Pages\ManagePricingGroups;
use App\Filament\Resources\Services\Pages\CreateService;
use App\Filament\Resources\PricingPlans\Pages\CreatePricingPlan;
use App\Filament\Resources\PricingPlans\Pages\EditPricingPlan;
use App\Filament\Resources\PricingPlans\Pages\ListPricingPlans;
use App\Filament\Resources\Services\Pages\EditService;
use App\Models\PricingGroup;
use App\Models\PricingPlan;
use App\Models\Project;
use App\Models\Service;
use App\Models\User;
use Database\Seeders\PricingPlanSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class ServicePagesAndPricingTest extends TestCase
{
    use DatabaseTransactions;

    public function test_software_crm_and_seo_have_their_own_pages_under_dich_vu(): void
    {
        // The button of the hero; the header menu links to the theme library on every page.
        $button = '<a class="btn btn-outline-light" href="'.route('themes.index').'">Xem kho giao diện</a>';
        foreach (['phan-mem', 'crm-booking', 'seo-quang-cao'] as $slug) {
            $service = Service::query()->where('slug', $slug)->firstOrFail();

            $this->assertSame(url('/dich-vu/'.$slug), $service->url);
            $this->get($service->url)->assertOk()->assertSee($service->title)->assertSee('Câu hỏi thường gặp')->assertDontSee($button, false);
        }
        $this->get('/dich-vu/website-doanh-nghiep')->assertSee($button, false);
    }

    /** Where the old addresses lead is in OldAddressTest. */
    public function test_the_old_prefixes_only_redirect_and_an_unknown_slug_is_not_found(): void
    {
        foreach (['/thiet-ke-website', '/thiet-ke-website/website-doanh-nghiep', '/dich-vu-van-hanh'] as $old) {
            $this->get($old)->assertStatus(301);
        }
        $this->get('/dich-vu/website-doanh-nghiep')->assertOk();
        $this->get('/dich-vu/khong-ton-tai')->assertNotFound();
    }

    public function test_hosting_lives_under_dich_vu_and_the_solution_and_product_pages_are_gone(): void
    {
        $this->get('/dich-vu/hosting-domain-email')->assertOk()->assertSee('Hosting');
        foreach (['/hosting-domain-email', '/giai-phap', '/san-pham'] as $gone) {
            $this->get($gone)->assertStatus(301);
        }

        Livewire::actingAs($this->admin(), 'admin')->test(CreateService::class)
            ->fillForm(['title' => 'Giữ chỗ', 'slug' => 'hosting-domain-email', 'is_active' => true])
            ->call('create')
            ->assertHasFormErrors(['slug']);
    }

    public function test_the_overview_links_to_every_kind_of_service_page(): void
    {
        $this->get(route('services.overview'))->assertOk()
            ->assertSee(url('/dich-vu/crm-booking'), false)
            ->assertSee(url('/dich-vu/website-doanh-nghiep'), false)
            ->assertSee(url('/dich-vu/hosting-bao-tri-website'), false);
    }

    public function test_hosting_add_ons_come_from_the_price_plans(): void
    {
        $plan = PricingPlan::query()->inGroup('hosting_addon')->where('name', 'SSL cao cấp')->firstOrFail();
        $plan->update(['price' => '123.000đ']);

        $this->get(route('hosting'))->assertOk()->assertSee('SSL cao cấp')->assertSee('123.000đ');
    }

    /** @return array<string, array{0: string, 1: string}> title => attributes, price of the rows under "Dịch vụ bổ sung" */
    private function extraRows(string $path): array
    {
        preg_match('#<section[^>]*id="mua-them".*?</section>#s', $this->get($path)->assertOk()->getContent(), $section);
        preg_match_all('#<(?:a|button) class="price-line"(.*?)>.*?price-line__title">(.*?)</strong>.*?price-line__price">(.*?)</span>#s', $section[0], $found, PREG_SET_ORDER);

        return collect($found)->mapWithKeys(fn (array $row): array => [html_entity_decode($row[2]) => [html_entity_decode($row[1]), html_entity_decode($row[3])]])->all();
    }

    public function test_every_service_sold_beside_hosting_opens_its_own_card_on_a_price_page(): void
    {
        $plans = PricingPlan::query()->inGroup('hosting_addon')->get();
        $page = $this->main('/bang-gia/ten-mien-email-ssl');

        foreach (['/bang-gia/hosting-ten-mien-email', route('hosting')] as $from) {
            $rows = $this->extraRows($from);
            $this->assertSame($plans->pluck('name')->all(), array_keys($rows));
            foreach ($plans as $plan) {
                $this->assertSame([' href="'.url('/bang-gia/ten-mien-email-ssl').'#goi-'.$plan->id.'"', $plan->priceText()], $rows[$plan->name]);
                $this->assertSame(1, substr_count($page, 'id="goi-'.$plan->id.'"'));
                $this->assertNotEmpty($plan->features, $plan->name);
            }
        }
    }

    public function test_an_extra_service_opens_its_price_page_and_shows_the_price_of_that_page(): void
    {
        $rows = fn (): array => array_map(fn (array $row): string => $row[0], $this->extraRows('/bang-gia/thiet-ke-website'));
        $pages = [
            'Hosting Website' => 'hosting-ten-mien-email', 'Tên miền & Email' => 'ten-mien-email-ssl',
            'Chăm sóc Website' => 'bao-tri-website', 'CRM & Phần mềm riêng' => 'phan-mem',
        ];

        $this->assertEquals(array_map(fn (string $path): string => ' href="'.url('/bang-gia/'.$path).'"', $pages), $rows());

        // One price, typed once: changing the plan changes the row that points to it.
        PricingPlan::query()->where('name', 'Bảo trì Cơ bản')->firstOrFail()->update(['price' => '777.000đ']);
        PricingPlan::query()->inGroup('hosting_addon')->where('name', 'Tên miền')->firstOrFail()->update(['price' => '888.000đ', 'price_suffix' => '/năm']);
        $prices = array_map(fn (array $row): string => $row[1], $this->extraRows('/bang-gia/thiet-ke-website'));
        $this->assertSame('Từ 777.000đ/tháng', $prices['Chăm sóc Website']);
        $this->assertSame('Từ 888.000đ/năm', $prices['Tên miền & Email']);

        // An admin clears one, and switches the page of another off: with no page left, both ask for a request.
        $plan = PricingPlan::query()->where('name', 'CRM & Phần mềm riêng')->firstOrFail();
        Livewire::actingAs($this->admin(), 'admin')->test(EditPricingPlan::class, ['record' => $plan->getRouteKey()])->fillForm(['detail_group_id' => null])->call('save')->assertHasNoFormErrors();
        PricingGroup::query()->where('slug', 'care')->firstOrFail()->update(['is_tab' => false]);

        $now = $rows();
        $this->assertStringContainsString('data-consult-need="CRM & Phần mềm riêng"', $now['CRM & Phần mềm riêng']);
        $this->assertStringContainsString('data-consult-need="Chăm sóc Website"', $now['Chăm sóc Website']);
        $this->assertStringContainsString('/bang-gia/hosting-ten-mien-email', $now['Hosting Website']);
    }

    public function test_prices_edit_in_the_list_and_features_in_one_text_box(): void
    {
        $plan = PricingPlan::query()->inGroup('website')->firstOrFail();

        Livewire::actingAs($this->admin(), 'admin')->test(ListPricingPlans::class)
            ->assertCanSeeTableRecords([$plan])
            ->assertTableColumnExists('price');

        Livewire::actingAs($this->admin(), 'admin')->test(EditPricingPlan::class, ['record' => $plan->getRouteKey()])
            ->assertFormSet(['features' => implode("\n", $plan->features)])
            ->fillForm(['features' => "Hạng mục một\n\n  Hạng mục hai  \n"])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame(['Hạng mục một', 'Hạng mục hai'], $plan->fresh()->features);
    }

    public function test_price_groups_are_rows_the_admin_edits_and_the_price_pages_follow_them(): void
    {
        $admin = $this->admin();

        Livewire::actingAs($admin, 'admin')->test(ManagePricingGroups::class)
            ->callAction('create', ['name' => 'Nhóm kiểm thử', 'slug' => 'nhom_kiem_thu', 'is_tab' => true, 'is_active' => true, 'order' => 99])
            ->assertHasNoActionErrors();

        $group = PricingGroup::query()->where('slug', 'nhom_kiem_thu')->firstOrFail();
        $this->assertSame(url('/bang-gia/nhom-kiem-thu'), $group->url);
        // Nothing to show yet: no line in the list, no empty page.
        $this->get(route('pricing'))->assertDontSee('Nhóm kiểm thử');
        $this->get($group->url)->assertNotFound();

        PricingPlan::query()->create(['pricing_group_id' => $group->id, 'name' => 'Gói trong nhóm mới', 'price' => '7đ', 'order' => 0, 'is_active' => true]);
        $this->get(route('pricing'))->assertSee('Nhóm kiểm thử')->assertSee('href="'.$group->url.'"', false)->assertDontSee('Gói trong nhóm mới');
        $this->get($group->url)->assertOk()->assertSee('Gói trong nhóm mới')->assertSee('<h1>Bảng giá nhóm kiểm thử</h1>', false);

        $group->update(['name' => 'Tên đã đổi']);
        $this->get(route('pricing'))->assertSee('Tên đã đổi')->assertDontSee('Nhóm kiểm thử');

        $group->update(['is_tab' => false]);
        $this->get(route('pricing'))->assertDontSee('Tên đã đổi');
        $this->get($group->url)->assertNotFound();
    }

    public function test_the_price_page_lists_every_table_without_tabs_and_each_opens_its_own_plans(): void
    {
        $list = $this->main('/bang-gia');
        preg_match_all('#<a class="price-line" href="([^"]+)"#', $list, $links);

        $this->assertSame(array_map(fn (string $path): string => url('/bang-gia/'.$path), [
            'thiet-ke-website', 'landing-cho-sale', 'landing-cho-nhom', 'phan-mem', 'hosting-ten-mien-email', 'bao-tri-website', 'ten-mien-email-ssl',
        ]), $links[1]);
        $this->get('/bang-gia')->assertSee('"@type":"FAQPage"', false);
        $this->assertStringNotContainsString('role="tab"', $list);
        $this->assertStringNotContainsString('class="price-card', $list);
        $this->assertStringContainsString('1.900.000đ năm đầu', $list);

        Cache::forget('sitemap:v5');
        $sitemap = $this->get('/sitemap.xml')->getContent();
        foreach ($links[1] as $url) {
            $this->assertStringContainsString('<loc>'.$url.'</loc>', $sitemap);
        }

        $hosting = $this->main('/bang-gia/hosting-ten-mien-email');
        preg_match_all('#<article class="price-card.*?<h3>(.*?)</h3>#s', $hosting, $names);
        $this->assertSame(['Hosting Basic', 'Hosting Business', 'Hosting Pro'], $names[1]);
        $this->assertStringContainsString('SSL cao cấp', $hosting);
        $this->get('/bang-gia/khong-co')->assertNotFound();
    }

    public function test_the_table_an_ai_returns_is_read_whole(): void
    {
        $plans = PricingGroup::query()->where('slug', 'landing_team')->firstOrFail()->plans()->orderBy('order')->get();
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
        $group = PricingGroup::query()->where('slug', 'landing_team')->firstOrFail();
        [$ten, $thirty] = $group->plans()->orderBy('order')->get()->all();
        $this->assertSame([], $this->comparison('/bang-gia/landing-cho-nhom'));

        $request = ComparisonText::request($group->name, collect([$ten, $thirty]), '');
        foreach ([$ten->name.': 20.000.000đ', '+ '.$thirty->features[0], '| So sánh | '.$ten->name.' | '.$thirty->name.' |'] as $needed) {
            $this->assertStringContainsString($needed, $request);
        }

        $admin = Livewire::actingAs($this->admin(), 'admin');
        $admin->test(ManagePricingGroups::class)
            ->callTableAction('edit', $group, ['comparison' => "| So sánh | Gói 12 trang |\n| Số trang | 12 |"])
            ->assertHasTableActionErrors(['comparison']);
        $this->assertSame([], $this->comparison('/bang-gia/landing-cho-nhom'));

        $admin->test(ManagePricingGroups::class)
            ->callTableAction('edit', $group, ['comparison' => "| So sánh | {$ten->name} | {$thirty->name} |\n|---|---|---|\n| Số trang | 10 | 30 |\n| Có người hỗ trợ | | có |"])
            ->assertHasNoTableActionErrors();
        // Opened again, it is the text to edit or to give to an AI once more.
        $admin->test(ManagePricingGroups::class)->mountTableAction('edit', $group->fresh())
            ->assertTableActionDataSet(['comparison' => "| So sánh | {$ten->name} | {$thirty->name} |\n| --- | --- | --- |\n| Số trang | 10 | 30 |\n| Có người hỗ trợ |  | Có |"]);

        $this->assertSame([
            '' => [$ten->name, $thirty->name],
            'Giá' => ['20.000.000đ', '54.000.000đ'],
            'Số trang' => ['10', '30'],
            'Có người hỗ trợ' => ['—', 'Có'],
        ], $this->comparison('/bang-gia/landing-cho-nhom'));

        // The price is never typed twice, and a plan taken down leaves the table.
        $ten->update(['price' => '21.000.000đ']);
        $this->assertSame(['21.000.000đ', '54.000.000đ'], $this->comparison('/bang-gia/landing-cho-nhom')['Giá']);
        $ten->update(['is_active' => false]);
        $this->assertSame([], $this->comparison('/bang-gia/landing-cho-nhom'));
    }

    /** What is between the header and the footer. */
    private function main(string $url): string
    {
        preg_match('#<main.*</main>#s', $this->get($url)->assertOk()->getContent(), $main);

        return $main[0];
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

    public function test_a_price_group_that_still_has_plans_cannot_be_deleted(): void
    {
        $group = PricingGroup::query()->where('slug', 'website')->firstOrFail();

        $this->expectException(QueryException::class);
        $group->delete();
    }

    public function test_a_plan_can_be_duplicated_hidden_from_the_list(): void
    {
        $plan = PricingPlan::query()->inGroup('website')->firstOrFail();

        Livewire::actingAs($this->admin(), 'admin')->test(ListPricingPlans::class)
            ->callTableAction('replicate', $plan);

        $copy = PricingPlan::query()->where('name', $plan->name.' (bản sao)')->firstOrFail();
        $this->assertFalse($copy->is_active);
        $this->assertSame($plan->price, $copy->price);
    }

    public function test_one_plan_typed_in_the_table_serves_several_services(): void
    {
        [$first, $second] = Service::query()->active()->where('is_landing', true)->ordered()->take(2)->get()->all();
        $first->pricingPlans()->detach();
        $second->pricingPlans()->detach();
        $this->get($first->url)->assertOk()->assertSee('Liên hệ để tư vấn')->assertDontSee('price-card', false);

        $name = 'Gói thử '.Str::random(8);
        Livewire::actingAs($this->admin(), 'admin')->test(CreatePricingPlan::class)
            ->fillForm([
                'name' => $name, 'price_prefix' => 'Từ', 'price' => '1.111.000đ', 'features' => 'Hạng mục A',
                'services' => [$first->id], 'show_in_table' => false,
            ])
            ->call('create')->assertHasNoFormErrors();
        $plan = PricingPlan::query()->where('name', $name)->firstOrFail();

        // The second service picks the same plan from its own form.
        Livewire::actingAs($this->admin(), 'admin')->test(EditService::class, ['record' => $second->getRouteKey()])
            ->fillForm(['pricingPlans' => [$plan->id]])
            ->call('save')->assertHasNoFormErrors();

        $this->assertEqualsCanonicalizing([$first->id, $second->id], $plan->services()->pluck('services.id')->all());
        foreach ([$first, $second] as $service) {
            $this->assertSame('Từ 1.111.000đ', $service->fresh()->price_label);
            $this->get($service->url)->assertSee($name)->assertSee('Hạng mục A')->assertSee('Từ 1.111.000đ');
        }
        $this->get(route('pricing.group', 'thiet-ke-website'))->assertOk()->assertDontSee($name);

        $plan->update(['show_in_table' => true, 'pricing_group_id' => PricingGroup::query()->where('slug', 'website')->value('id'), 'price' => '2.222.000đ', 'order' => 0]);
        foreach ([$first->url, $second->url, route('pricing.group', 'thiet-ke-website'), route('home')] as $url) {
            $this->get($url)->assertSee($name)->assertSee('2.222.000đ')->assertDontSee('1.111.000đ');
        }
        Livewire::actingAs($this->admin(), 'admin')->test(ListPricingPlans::class)
            ->assertCanSeeTableRecords([$plan])
            ->set('activeTab', 'service')->assertCanSeeTableRecords([$plan]);
    }

    public function test_deleting_a_service_keeps_its_plans_for_the_others(): void
    {
        $service = Service::query()->create(['title' => 'Dịch vụ tạm', 'slug' => 'dich-vu-tam-'.Str::lower(Str::random(6)), 'is_active' => true]);
        $plan = PricingPlan::query()->create(['name' => 'Gói dùng chung', 'price' => '1đ', 'show_in_table' => false]);
        $service->pricingPlans()->attach($plan);

        $service->delete();

        $this->assertNotNull($plan->fresh());
        $this->assertSame(0, $plan->services()->count());
    }

    public function test_the_website_and_landing_services_start_with_their_plans(): void
    {
        $landing = Service::query()->where('slug', 'landing-page')->firstOrFail();
        $business = Service::query()->where('slug', 'website-doanh-nghiep')->firstOrFail();
        $landing->pricingPlans()->detach();
        $business->pricingPlans()->detach();

        (new PricingPlanSeeder)->linkServices();
        (new PricingPlanSeeder)->linkServices();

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

        // An extra of the price page is the same service as the plans: it cannot start below the cheapest one.
        $amount = fn (PricingPlan $plan): int => (int) preg_replace('/\D/', '', $plan->price);
        foreach (['Hosting Website' => 'hosting', 'Chăm sóc Website' => 'care'] as $extra => $group) {
            $cheapest = PricingPlan::query()->inGroup($group)->get()->min($amount);
            $this->assertSame($cheapest, $amount(PricingPlan::query()->inGroup('addon')->where('name', $extra)->firstOrFail()), $extra);
        }
    }

    public function test_the_rental_page_shows_the_price_of_the_price_table(): void
    {
        $service = Service::query()->where('slug', 'thue-website-tron-goi')->firstOrFail();

        $this->assertSame('Từ 1.500.000đ/tháng', $service->price_label);
        $this->get($service->url)->assertOk()->assertSee('Từ 1.500.000đ/tháng');
    }

    public function test_the_comparison_shows_each_plan_its_own_column(): void
    {
        $table = $this->comparison('/bang-gia/thiet-ke-website');

        $this->assertSame(
            ['Landing Page' => 'Chạy quảng cáo', 'Website Doanh nghiệp B2B' => 'Doanh nghiệp vừa và nhỏ', 'Website Cao cấp / Hệ thống' => 'Nghiệp vụ riêng'],
            array_combine($table[''], $table['Hợp với']),
        );
        $this->assertSame(['—', 'Theo gói', 'Có'], $table['Tính năng nâng cao']);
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

    private function admin(): User
    {
        return User::query()->whereHas('roles', fn ($query) => $query->where('name', 'super_admin'))->firstOrFail();
    }
}
