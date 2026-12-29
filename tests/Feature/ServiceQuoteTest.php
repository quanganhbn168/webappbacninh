<?php

namespace Tests\Feature;

use App\Filament\Resources\Services\Pages\EditService;
use App\Models\PricingPlan;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Livewire\Livewire;
use Tests\TestCase;

/** The quote of a service as a PDF: always the plans of today, and only where its terms are written. */
class ServiceQuoteTest extends TestCase
{
    use DatabaseTransactions;

    private const TERMS = [
        ['title' => 'VAT', 'text' => 'Giá trên chưa bao gồm VAT.'],
        ['title' => 'Thanh toán', 'text' => 'Thường chia 2 đợt: đặt cọc và bàn giao.'],
    ];

    private function service(?array $terms = self::TERMS): Service
    {
        $suffix = Str::lower(Str::random(8));
        $service = Service::query()->create(['title' => 'Dịch vụ '.$suffix, 'slug' => 'dv-'.$suffix, 'is_landing' => true, 'is_active' => true, 'quote_terms' => $terms]);
        foreach (['Gói nhỏ' => '6.000.000đ', 'Gói lớn' => '10.000.000đ'] as $name => $price) {
            PricingPlan::query()->create(['service_id' => $service->id, 'name' => $name, 'price' => $price, 'features' => ['Trang quản trị'], 'is_active' => true]);
        }

        return $service->refresh();
    }

    private function words(Service $service): string
    {
        return view('site.services.quote', ['service' => $service->fresh(), 'comparison' => $service->fresh()->comparisonTable(), 'updated' => now()])->render();
    }

    private function download(Service $service): TestResponse
    {
        return $this->get("/dich-vu/{$service->slug}/bao-gia.pdf");
    }

    public function test_the_quote_downloads_as_a_pdf_that_google_leaves_alone(): void
    {
        $service = $this->service();
        $response = $this->download($service)->assertOk()->assertHeader('Content-Type', 'application/pdf')->assertHeader('X-Robots-Tag', 'noindex')
            ->assertHeader('Content-Disposition', 'attachment; filename="bao-gia-'.$service->slug.'.pdf"');

        $this->assertStringStartsWith('%PDF-', $response->getContent());
        // Without our own files dompdf falls back to a font that cannot write Vietnamese.
        $this->assertStringContainsString('Roboto', $response->getContent());
        $this->assertStringContainsString('Unbounded', $response->getContent());
    }

    public function test_a_price_changed_on_the_site_changes_the_quote(): void
    {
        $service = $this->service();
        $before = $this->download($service)->getContent();
        $this->assertSame($before, $this->download($service)->getContent());

        $service->ownPlans()->where('name', 'Gói nhỏ')->firstOrFail()->update(['price' => '7.000.000đ']);

        $this->assertStringContainsString('7.000.000đ', $this->words($service));
        $this->assertNotSame($before, $this->download($service)->getContent());
    }

    public function test_a_service_without_terms_or_out_of_sight_has_no_quote(): void
    {
        $without = $this->service(null);
        $this->download($without)->assertNotFound();
        $this->get('/dich-vu/'.$without->slug)->assertOk()->assertDontSee('Tải báo giá');

        $hidden = $this->service();
        $hidden->update(['is_active' => false]);
        $this->download($hidden)->assertNotFound();
    }

    public function test_the_button_stands_on_the_service_page_and_the_price_page(): void
    {
        $service = $this->service();
        $link = 'href="'.route('services.quote', $service->slug).'"';

        $this->get('/dich-vu/'.$service->slug)->assertOk()->assertSee($link, false);
        $this->get('/bang-gia')->assertOk()->assertSee($link, false);
    }

    public function test_the_time_of_each_plan_stands_with_its_own_plan(): void
    {
        $service = $this->service();
        $service->ownPlans()->where('name', 'Gói nhỏ')->firstOrFail()->update(['comparison_answers' => [['label' => 'Thời gian làm', 'answer' => '7 - 10 ngày']]]);
        $service->ownPlans()->where('name', 'Gói lớn')->firstOrFail()->update(['comparison_answers' => [['label' => 'Thời gian làm', 'answer' => 'Theo hợp đồng']]]);

        $this->assertMatchesRegularExpression('#Gói nhỏ</h2>(?:(?!</h2>).)*Làm trong 7 - 10 ngày.*Gói lớn</h2>(?:(?!</h2>).)*Thời gian: theo hợp đồng#su', $this->words($service));
    }

    public function test_the_terms_are_one_box_of_text_in_the_admin(): void
    {
        $service = $this->service();
        $admin = User::query()->whereHas('roles', fn ($query) => $query->where('name', 'super_admin'))->firstOrFail();

        Livewire::actingAs($admin, 'admin')->test(EditService::class, ['record' => $service->getRouteKey()])
            ->assertFormSet(['quote_terms' => "VAT: Giá trên chưa bao gồm VAT.\nThanh toán: Thường chia 2 đợt: đặt cọc và bàn giao."])
            ->fillForm(['quote_terms' => 'Một dòng không có tên mục'])->call('save')->assertHasFormErrors(['quote_terms'])
            ->fillForm(['quote_terms' => "Tên miền: Gồm .com hoặc .vn năm đầu.\n\nBảo hành: 12 tháng."])->call('save')->assertHasNoFormErrors();

        // MySQL keeps the keys of a JSON object in an order of its own.
        $this->assertEquals([
            ['title' => 'Tên miền', 'text' => 'Gồm .com hoặc .vn năm đầu.'],
            ['title' => 'Bảo hành', 'text' => '12 tháng.'],
        ], $service->fresh()->quote_terms);
    }
}
