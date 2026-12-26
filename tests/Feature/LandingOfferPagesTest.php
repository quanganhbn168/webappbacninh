<?php

namespace Tests\Feature;

use App\Enums\LandingTemplate;
use App\Filament\Resources\LandingPages\Pages\CreateLandingPage;
use App\Filament\Resources\LandingPages\Pages\EditLandingPage;
use App\Models\LandingPage;
use App\Models\PricingPlan;
use App\Models\Service;
use App\Models\Template;
use App\Models\User;
use Database\Seeders\LandingPageSeeder;
use Database\Seeders\TemplateSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Livewire\Livewire;
use Tests\TestCase;

/** The landing pages, edited in the admin, that sell our own landing pages. */
class LandingOfferPagesTest extends TestCase
{
    use DatabaseTransactions;

    private const SALE = '/landing/'.LandingPageSeeder::SALE;

    private const TEAM = '/landing/'.LandingPageSeeder::TEAM;

    private function admin(): User
    {
        return User::query()->whereHas('roles', fn ($query) => $query->where('name', 'super_admin'))->firstOrFail();
    }

    private function landing(string $slug): LandingPage
    {
        return LandingPage::query()->where('slug', $slug)->firstOrFail();
    }

    /** The words of one plan card, by the plan's name; null when the page does not show it. */
    private function card(string $url, string $plan): ?string
    {
        $html = $this->get($url)->assertOk()->getContent();
        preg_match_all('#<article class="price-card.*?</article>#s', $html, $cards);

        foreach ($cards[0] as $card) {
            if (str_contains($card, '<h3>'.e($plan).'</h3>')) {
                return preg_replace('/\s+/', ' ', strip_tags($card));
            }
        }

        return null;
    }

    /** What is between the header and the footer. */
    private function main(string $url): string
    {
        $html = $this->get($url)->assertOk()->getContent();
        $this->assertSame(1, preg_match('#<main.*</main>#s', $html, $main));

        return $main[0];
    }

    public function test_each_page_sells_its_own_plans(): void
    {
        $sale = $this->card(self::SALE, 'Trọn gói cho sale');
        $this->assertStringContainsString('1.900.000đ', (string) $sale);
        $this->assertStringContainsString('700.000đ/năm', (string) $sale);
        $this->assertNull($this->card(self::SALE, 'Gói 10 trang theo khung'));

        $this->assertStringContainsString('20.000.000đ', (string) $this->card(self::TEAM, 'Gói 10 trang theo khung'));
        $this->assertStringContainsString('54.000.000đ', (string) $this->card(self::TEAM, 'Gói 30 trang theo khung'));
        $this->assertNull($this->card(self::TEAM, 'Trọn gói cho sale'));
    }

    public function test_a_price_changed_in_the_admin_changes_on_every_page_that_shows_it(): void
    {
        PricingPlan::query()->where('name', 'Trọn gói cho sale')->firstOrFail()->update(['price' => '1.234.000đ']);
        PricingPlan::query()->where('name', 'Gói 10 trang theo khung')->firstOrFail()->update(['price' => '19.876.000đ']);

        foreach ([self::SALE, '/dich-vu/landing-page-o-to'] as $url) {
            $this->assertStringContainsString('1.234.000đ', (string) $this->card($url, 'Trọn gói cho sale'), $url);
        }
        foreach ([self::TEAM, '/', Service::query()->where('slug', 'landing-page')->firstOrFail()->url] as $url) {
            $this->assertStringContainsString('19.876.000đ', (string) $this->card($url, 'Gói 10 trang theo khung'), $url);
        }
    }

    public function test_an_admin_edits_the_words_the_address_and_the_blocks(): void
    {
        $this->actingAs($this->admin(), 'admin');
        $page = $this->landing(LandingPageSeeder::TEAM);

        Livewire::test(EditLandingPage::class, ['record' => $page->getKey()])
            ->fillForm([
                'slug' => 'nhom-sale-moi',
                'content.hero_title' => 'Tiêu đề anh vừa sửa',
                'content.split_items' => [],
                'content.price_link_label' => null,
            ])
            ->call('save')->assertHasNoFormErrors();

        $this->get(self::TEAM)->assertNotFound();
        $main = $this->main('/landing/nhom-sale-moi');
        $this->assertStringContainsString('<h1>Tiêu đề anh vừa sửa', $main);
        $this->assertStringNotContainsString('id="chia-trang"', $main);
        // Left blank on purpose: neither the old text nor the sample of the layout comes back.
        $this->assertStringNotContainsString('/dich-vu/landing-page"', $main);
        $this->assertStringNotContainsString('Làm cho cả nhóm từ 10 trang', $main);
        // What was not touched stays.
        $this->assertStringContainsString('Trưởng nhóm hay hỏi', $main);

        // The price page follows the page to its new address, and opens the service page once it is off.
        $this->assertStringContainsString('href="'.url('/landing/nhom-sale-moi').'#gia"', $this->main('/bang-gia'));
        $page->refresh()->update(['is_active' => false]);
        $this->get('/landing/nhom-sale-moi')->assertNotFound();
        $prices = $this->main('/bang-gia');
        $this->assertStringNotContainsString('/landing/nhom-sale-moi', $prices);
        $this->assertStringContainsString('href="'.url('/dich-vu/landing-page-cho-nhom-sale').'#bang-gia"', $prices);
    }

    public function test_an_admin_makes_another_page_from_the_layout_without_typing_a_price(): void
    {
        $this->actingAs($this->admin(), 'admin');

        Livewire::test(CreateLandingPage::class)
            ->fillForm(['template' => LandingTemplate::Offer->value])
            ->fillForm(['name' => 'Trang thử', 'slug' => 'trang-thu-offer', 'service_id' => Service::query()->where('slug', 'landing-page-cho-nhom-sale')->value('id')])
            ->call('create')->assertHasNoFormErrors();

        $this->assertNotNull($this->card('/landing/trang-thu-offer', 'Gói 30 trang theo khung'));
        $this->get('/landing/trang-thu-offer')->assertSee('<meta name="robots" content="noindex, nofollow">', false);
    }

    public function test_the_page_stands_without_plans_or_designs(): void
    {
        PricingPlan::query()->update(['is_active' => false]);
        Template::query()->whereIn('slug', array_column(TemplateSeeder::RUNNING_LANDINGS, 'slug'))->update(['is_active' => false]);

        foreach ([self::SALE, self::TEAM] as $url) {
            $main = $this->main($url);
            foreach (['id="gia"', 'href="#gia"', 'id="mau"', 'href="#mau"', 'class="phones"'] as $gone) {
                $this->assertStringNotContainsString($gone, $main, $url);
            }
        }
    }

    public function test_the_designs_come_from_the_catalog_in_the_chosen_order(): void
    {
        $page = $this->landing(LandingPageSeeder::SALE);
        $ids = $page->content['theme_ids'];
        $this->assertCount(3, $ids);

        $page->update(['content' => ['theme_ids' => [$ids[2], $ids[0]]] + $page->content]);
        Template::query()->whereKey($ids[0])->update(['name' => 'Tên sửa ở kho']);

        $main = $this->main(self::SALE);
        preg_match_all('#<a class="sample" href="([^"]+)"#', $main, $links);
        $this->assertSame(['https://xe01.landingpage.webappbacninh.vn', 'https://bds01.landingpage.webappbacninh.vn'], $links[1]);
        $this->assertStringContainsString('<h3>Tên sửa ở kho</h3>', $main);

        $phones = substr($main, (int) strpos($main, 'class="phones"'));
        $this->assertSame(2, substr_count(substr($phones, 0, (int) strpos($phones, '</div>')), '<img'));
    }

    public function test_the_campaign_code_runs_for_visitors_only(): void
    {
        $this->landing(LandingPageSeeder::SALE)->update(['head_code' => '<script>window.maChienDich=1</script>']);

        $this->get(self::SALE)->assertSee('window.maChienDich=1', false);
        $this->get(self::TEAM)->assertDontSee('window.maChienDich=1', false);
        $this->actingAs($this->admin(), 'admin')
            ->get(self::SALE)->assertOk()->assertDontSee('window.maChienDich=1', false);
    }

    public function test_the_header_menu_and_the_sitemap_lead_to_both_pages(): void
    {
        $header = $this->get('/')->assertOk()->getContent();
        $header = substr($header, 0, (int) strpos($header, '<main'));
        Cache::forget('sitemap:v6');
        $sitemap = $this->get('/sitemap.xml')->assertOk()->getContent();

        foreach ([self::SALE, self::TEAM] as $url) {
            $this->assertStringContainsString($url.'"', $header);
            $this->assertStringContainsString('<loc>'.url($url).'</loc>', $sitemap);
        }

        // Pages made only for ads stay out.
        $this->landing(LandingPageSeeder::SALE)->update(['noindex' => true]);
        Cache::forget('sitemap:v6');
        $this->assertStringNotContainsString('<loc>'.url(self::SALE).'</loc>', $this->get('/sitemap.xml')->getContent());
    }
}
