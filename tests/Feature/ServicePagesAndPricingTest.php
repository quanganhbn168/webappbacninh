<?php

namespace Tests\Feature;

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
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class ServicePagesAndPricingTest extends TestCase
{
    use DatabaseTransactions;

    public function test_software_crm_and_seo_have_their_own_pages_under_dich_vu(): void
    {
        foreach (['phan-mem', 'crm-booking', 'seo-quang-cao'] as $slug) {
            $service = Service::query()->where('slug', $slug)->firstOrFail();

            $this->assertSame(url('/dich-vu/'.$slug), $service->url);
            $this->get($service->url)->assertOk()->assertSee($service->title)->assertSee('Câu hỏi thường gặp')->assertDontSee('Xem kho giao diện');
        }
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

    public function test_price_groups_are_rows_the_admin_edits_and_the_pricing_tabs_follow_them(): void
    {
        $admin = $this->admin();

        Livewire::actingAs($admin, 'admin')->test(ManagePricingGroups::class)
            ->callAction('create', ['name' => 'Nhóm kiểm thử', 'slug' => 'nhom_kiem_thu', 'is_tab' => true, 'is_active' => true, 'order' => 99])
            ->assertHasNoActionErrors();

        $group = PricingGroup::query()->where('slug', 'nhom_kiem_thu')->firstOrFail();
        PricingPlan::query()->create(['pricing_group_id' => $group->id, 'name' => 'Gói trong nhóm mới', 'price' => '7đ', 'order' => 0, 'is_active' => true]);

        $this->get(route('pricing'))->assertSee('Nhóm kiểm thử')->assertSee('Gói trong nhóm mới');

        $group->update(['name' => 'Tên đã đổi']);
        $this->get(route('pricing'))->assertSee('Tên đã đổi')->assertDontSee('Nhóm kiểm thử');

        $group->update(['is_tab' => false]);
        $this->get(route('pricing'))->assertDontSee('Tên đã đổi');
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
        $this->get(route('pricing'))->assertDontSee($name);

        $plan->update(['show_in_table' => true, 'pricing_group_id' => PricingGroup::query()->where('slug', 'website')->value('id'), 'price' => '2.222.000đ', 'order' => 0]);
        foreach ([$first->url, $second->url, route('pricing'), route('home')] as $url) {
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
        $html = $this->get(route('pricing'))->assertOk()->getContent();
        preg_match('#<table class="table compare-table">.*?</table>#s', $html, $table);
        preg_match_all('#<th scope="col"[^>]*>(.*?)</th>#s', $table[0], $heads);
        preg_match('#Hợp với</th>(.*?)</tr>#s', $table[0], $row);
        preg_match_all('#<td>(.*?)</td>#s', $row[1], $cells);

        $this->assertSame(
            ['Landing Page' => 'Chạy quảng cáo', 'Website Doanh nghiệp B2B' => 'Doanh nghiệp vừa và nhỏ', 'Website Cao cấp / Hệ thống' => 'Nghiệp vụ riêng'],
            array_combine(array_slice($heads[1], 1), array_map(trim(...), $cells[1])),
        );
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
