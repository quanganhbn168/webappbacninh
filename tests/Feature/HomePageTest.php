<?php

namespace Tests\Feature;

use App\Models\Lead;
use App\Models\PricingPlan;
use Illuminate\Foundation\Testing\DatabaseTransactions;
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
        $this->assertStringContainsString('<p class="eyebrow">Đối tác Kỹ thuật Website và Hạ tầng Doanh nghiệp tại Bắc Ninh</p>', $html);
        $this->assertStringContainsString('<h1>Thiết kế Website Doanh nghiệp &amp; Vận hành Hạ tầng Trọn gói</h1>', $html);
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

        $this->assertStringContainsString('Hạ tầng &amp; Bảo trì định kỳ', $prices);
        $this->assertStringContainsString('Thiết kế Website &amp; WaaS', $prices);
        foreach (['600.000đ', '1.200.000đ', '2.500.000đ', '3.500.000 – 5.000.000đ', '10.000.000 – 15.000.000đ', '22.000.000đ', '1.500.000 – 2.500.000đ'] as $price) {
            $this->assertStringContainsString($price, $prices);
        }
        $this->assertStringContainsString('chưa bao gồm thuế VAT', $prices);

        PricingPlan::query()->where('name', 'Bảo trì Cơ bản')->update(['price' => '777.000đ']);
        $this->get('/')->assertSee('777.000đ')->assertDontSee('600.000đ');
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
