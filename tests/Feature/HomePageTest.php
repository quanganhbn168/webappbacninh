<?php

namespace Tests\Feature;

use App\Models\Lead;
use App\Models\Page;
use App\Models\PricingPlan;
use App\Models\Service;
use App\Models\Project;
use Awcodes\Curator\Models\Media;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Tests\TestCase;

class HomePageTest extends TestCase
{
    use DatabaseTransactions;

    /** The part of the page inside one section, found by its id. */
    private function section(string $html, string $id): string
    {
        $this->assertSame(1, preg_match('#<section[^>]*id="'.$id.'".*?</section>#s', $html, $match), 'Missing section '.$id);

        return $match[0];
    }

    public function test_the_home_page_is_the_seven_blocks_in_order(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        $positions = array_map(fn (string $id): int|false => strpos($html, 'id="'.$id.'"'), ['noi-dau', 'dich-vu', 'du-an', 'kho-giao-dien', 'bang-gia', 'soi-loi-web']);
        $this->assertNotContains(false, $positions);
        $sorted = $positions;
        sort($sorted);
        $this->assertSame($sorted, $positions);

        // One h1, and the small line above it is a paragraph, not a heading.
        $this->assertSame(1, preg_match_all('#<h1[ >]#', $html));
        $this->assertStringContainsString('<p class="eyebrow">Thiết kế, quản trị và bảo trì website</p>', $html);
        $this->assertStringContainsString('<h1>Thiết kế website tại Bắc Ninh cho doanh nghiệp, vận hành trọn gói</h1>', $html);
    }

    public function test_the_websites_shown_at_the_top_have_all_their_pictures(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        $this->assertSame(4, substr_count($html, 'data-showcase-pick='));
        preg_match_all('#/(images/showcase/[a-z0-9-]+\.webp)#', $html, $pictures);
        $pictures = array_unique($pictures[1]);
        $this->assertCount(15, $pictures); // four sites: two computer sizes and one phone, plus the opening screen
        // Only the opening screen may slow the page down: the long pictures wait for the script.
        preg_match_all('#\s(?:src|srcset)="[^"]*images/showcase/hgtrip([a-z0-9-]*)\.webp#', $this->section($html, 'dau-trang'), $loaded);
        $this->assertSame(['-top', '-top', '-top'], array_map(fn (string $name): string => substr($name, 0, 4), $loaded[1]));
        foreach ($pictures as $picture) {
            $this->assertFileExists(public_path($picture));
        }
    }

    public function test_a_banner_picture_chosen_in_the_admin_replaces_the_websites(): void
    {
        $picture = Media::query()->create([
            'disk' => 'public', 'directory' => 'media', 'visibility' => 'public', 'name' => 'banner-moi', 'path' => 'media/banner-moi.webp',
            'width' => 1600, 'height' => 900, 'size' => 1000, 'type' => 'image/webp', 'ext' => 'webp',
        ]);
        Page::query()->where('key', 'home')->firstOrFail()->update(['banner_image_id' => $picture->id]);

        $html = $this->get('/')->assertOk()->getContent();
        $this->assertSame(1, preg_match('#<div class="page-hero__art">.*?banner-moi.*?</div>#s', $html));
        $this->assertStringNotContainsString('data-showcase', $html);
        $this->assertStringNotContainsString('page-hero--showcase', $html);
    }

    public function test_projects_already_running_at_the_top_are_not_repeated_below(): void
    {
        Project::query()->update(['is_active' => false]);
        $add = fn (string $title, ?string $link): Project => Project::query()->create([
            'title' => $title, 'slug' => Str::slug($title), 'link' => $link, 'is_active' => true, 'is_featured' => true,
        ]);
        $add('Web ở đầu trang', 'https://www.hgtrip.vn/');
        $add('Dự án thứ hai', 'https://example.com');
        $add('Dự án thứ ba', null);

        // Too few others: every project shows, none is held back.
        $projects = $this->section($this->get('/')->assertOk()->getContent(), 'du-an');
        $this->assertStringContainsString('Web ở đầu trang', $projects);

        $add('Dự án thứ tư', 'https://example.org');
        $projects = $this->section($this->get('/')->assertOk()->getContent(), 'du-an');
        $this->assertStringNotContainsString('Web ở đầu trang', $projects);
        $this->assertSame(3, substr_count($projects, '<article'));
    }

    public function test_the_agency_block_speaks_about_agencies(): void
    {
        // It used to pick up the title of the last service pillar.
        $agency = $this->section($this->get('/')->assertOk()->getContent(), 'agency');

        $this->assertSame(1, preg_match('#<h2>Đối tác kỹ thuật cho agency#', $agency));
    }

    public function test_the_pictures_drawn_for_the_home_page_exist(): void
    {
        // One photo of the server room, and the telephone in its two sizes.
        preg_match_all('#/(images/(?:home|objects)/[a-z0-9-]+\.webp)#', $this->get('/')->assertOk()->getContent(), $pictures);
        $pictures = array_values(array_unique($pictures[1]));

        $this->assertEqualsCanonicalizing(['images/home/may-chu-dem.webp', 'images/objects/dien-thoai-ban-360.webp', 'images/objects/dien-thoai-ban.webp'], $pictures);
        foreach ($pictures as $picture) {
            $this->assertFileExists(public_path($picture));
        }
    }

    public function test_an_industry_without_a_theme_to_try_invites_the_visitor_to_send_a_website(): void
    {
        $themes = $this->section($this->get('/')->assertOk()->getContent(), 'kho-giao-dien');
        $panes = array_slice(explode('<div class="tab-pane', $themes), 1);

        $this->assertCount(3, $panes);
        foreach ($panes as $pane) {
            $this->assertSame(! str_contains($pane, 'Mở xem thử'), str_contains($pane, 'Gửi website tham khảo'));
        }
        $this->assertStringContainsString('Gửi website tham khảo', $themes);
        $this->assertStringContainsString('Mở xem thử', $themes);
    }

    public function test_the_three_pillars_link_to_pages_that_exist(): void
    {
        $html = $this->get('/')->assertOk()->getContent();
        $pillars = $this->section($html, 'dich-vu');

        $this->assertSame(3, substr_count($pillars, '<article'));
        preg_match_all('#class="btn[^"]*"\s+href="([^"]+)"#', $pillars, $links);
        $this->assertCount(3, $links[1]);
        foreach ($links[1] as $link) {
            $this->get($link)->assertOk();
        }
    }

    public function test_the_price_tabs_follow_the_price_table(): void
    {
        $html = $this->get('/')->assertOk()->getContent();
        $prices = $this->section($html, 'bang-gia');

        $this->assertStringContainsString('>Bảo trì website</button>', $prices);
        $this->assertStringContainsString('>Thiết kế và thuê website</button>', $prices);
        $this->assertStringContainsString('>Landing page</button>', $prices);
        foreach (['600.000đ', '1.200.000đ', '2.500.000đ', '3.000.000đ', '10.000.000đ', '22.000.000đ', '1.500.000đ'] as $price) {
            $this->assertStringContainsString($price, $prices);
        }
        $this->assertStringContainsString('chưa bao gồm thuế VAT', $prices);

        PricingPlan::query()->where('name', 'Bảo trì Cơ bản')->update(['price' => '777.000đ']);
        $this->get('/')->assertSee('777.000đ')->assertDontSee('600.000đ');
    }

    public function test_every_plan_of_the_price_block_links_to_its_own_card_on_the_page_of_its_service(): void
    {
        $links = function (): array {
            preg_match_all('#<article class="price-card.*?</article>#s', $this->section($this->get('/')->assertOk()->getContent(), 'bang-gia'), $cards);

            return array_map(function (string $card): array {
                preg_match('#<h3>(.*?)</h3>#', $card, $name);
                preg_match('#<a class="link-arrow price-card__details" href="([^"]+)">Xem chi tiết#', $card, $link);

                return [html_entity_decode($name[1]), $link[1] ?? null];
            }, $cards[0]);
        };
        // plan => the page of the service it belongs to; a borrowed plan leads to its own service, not to the tab's.
        $pages = [
            'Bảo trì Cơ bản' => '/dich-vu/hosting-bao-tri-website', 'Bảo trì Tiêu chuẩn' => '/dich-vu/hosting-bao-tri-website', 'Bảo trì Toàn diện' => '/dich-vu/hosting-bao-tri-website',
            'Website Doanh nghiệp B2B' => '/dich-vu/website-doanh-nghiep', 'Website Cao cấp / Hệ thống' => '/dich-vu/website-doanh-nghiep',
            'Thuê Website trọn gói (WaaS)' => '/dich-vu/thue-website-tron-goi',
            'Theo khung có sẵn' => '/dich-vu/landing-page', 'Gói 10 trang theo khung' => '/landing/cho-nhom-sale',
            'Gói 30 trang theo khung' => '/landing/cho-nhom-sale', 'Thiết kế riêng' => '/dich-vu/landing-page',
        ];
        $expected = fn (array $pages): array => array_map(fn (string $name): array => [
            $name, $pages[$name] ? url($pages[$name]).'#goi-'.PricingPlan::query()->where('name', $name)->value('id') : null,
        ], array_keys($pages));

        $this->assertSame($expected($pages), $links());
        foreach ($links() as [$name, $link]) {
            [$url, $card] = explode('#', $link);
            $this->get($url)->assertOk()->assertSee('id="'.$card.'"', false)->assertDontSee('price-card__details');
        }

        // A plan borrowed from a service that is hidden must not send visitors away from what they chose.
        Service::query()->where('slug', 'landing-page-cho-nhom-sale')->firstOrFail()->update(['is_active' => false]);
        $pages['Gói 10 trang theo khung'] = $pages['Gói 30 trang theo khung'] = null;
        $this->assertSame($expected($pages), $links());
    }

    public function test_the_theme_block_has_three_industry_tabs_with_four_themes_at_most(): void
    {
        $themes = $this->section($this->get('/')->assertOk()->getContent(), 'kho-giao-dien');

        foreach (['Sản xuất – Công nghiệp', 'Xây dựng – Nội thất', 'Thương mại – Dịch vụ'] as $tab) {
            $this->assertStringContainsString($tab, $themes);
        }
        preg_match_all('#<div class="tab-pane[^>]*>(.*?)</div>\s*(?=<div class="tab-pane|</div>\s*</div>\s*</section>)#s', $themes, $panes);
        $this->assertNotEmpty($panes[0]);
        foreach ($panes[0] as $pane) {
            $this->assertLessThanOrEqual(4, substr_count($pane, '<article'));
        }
        $this->assertStringContainsString('Dùng mẫu này', $themes);
    }

    public function test_the_free_check_form_saves_a_lead_with_three_fields(): void
    {
        $form = $this->section($this->get('/')->assertOk()->getContent(), 'soi-loi-web');
        preg_match_all('#<(?:input|select)\s[^>]*name="([^"]+)"#', $form, $fields);
        // Beside the three the visitor fills in: the CSRF token, the form kind and the bot trap.
        $this->assertEqualsCanonicalizing(['_token', 'kind', 'website', 'audit_url', 'phone', 'need'], array_unique($fields[1]));

        $this->postJson(route('leads.store'), ['kind' => 'audit', 'audit_url' => 'congty.vn', 'phone' => '0912345678', 'need' => 'Bảo trì website'])
            ->assertCreated();

        $lead = Lead::query()->latest('id')->firstOrFail();
        $this->assertSame('0912345678', $lead->phone);
        $this->assertSame('Bảo trì website', $lead->need);
        $this->assertSame('Website cần kiểm tra: congty.vn', $lead->message);
    }

    public function test_the_free_check_form_still_needs_a_phone_and_other_forms_still_need_a_name(): void
    {
        $this->postJson(route('leads.store'), ['kind' => 'audit', 'audit_url' => 'congty.vn'])->assertUnprocessable()->assertJsonValidationErrors('phone');
        $this->postJson(route('leads.store'), ['phone' => '0912345678'])->assertUnprocessable()->assertJsonValidationErrors('name');
    }
}
