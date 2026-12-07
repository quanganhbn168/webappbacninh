<?php

namespace Tests\Feature;

use App\Filament\Resources\OperationServices\Pages\CreateOperationService;
use App\Filament\Resources\Services\Pages\CreateService;
use App\Filament\Resources\Services\Pages\EditService;
use App\Models\OperationService;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class ServiceManagementTest extends TestCase
{
    use DatabaseTransactions;

    public function test_faqs_edited_in_the_admin_appear_on_the_service_page(): void
    {
        $service = Service::query()->where('is_landing', true)->firstOrFail();

        Livewire::actingAs($this->admin(), 'admin')->test(EditService::class, ['record' => $service->getRouteKey()])
            ->fillForm([
                'faqs' => '<p>Câu hỏi kiểm thử?</p><p>Câu trả lời kiểm thử.</p>',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->get($service->url)->assertOk()
            ->assertSee('Câu hỏi kiểm thử?')
            ->assertSee('"@type":"FAQPage"', false);
    }

    public function test_every_service_is_one_flat_path_under_dich_vu(): void
    {
        $landing = Service::query()->where('is_landing', true)->firstOrFail();
        $simple = Service::query()->create(['title' => 'Dịch vụ đơn giản', 'slug' => 'dich-vu-don-gian-'.Str::lower(Str::random(6)), 'content' => '<p>Nội dung đơn giản</p>', 'is_active' => true]);
        $operation = OperationService::query()->where('is_active', true)->firstOrFail();

        foreach ([$landing, $simple, $operation] as $service) {
            $this->assertSame(url('/dich-vu/'.$service->slug), $service->url);
            $this->get($service->url)->assertOk();
        }
        $this->get($simple->url)->assertSee('Nội dung đơn giản', false);

        // The old prefixes and the site root no longer serve a service.
        $this->get('/thiet-ke-website/'.$landing->slug)->assertNotFound();
        $this->get('/dich-vu-van-hanh/'.$operation->slug)->assertNotFound();
        $this->get('/'.$simple->slug)->assertNotFound();
    }

    public function test_a_service_slug_cannot_be_taken_by_a_service_or_an_operation_service(): void
    {
        $taken = Service::query()->firstOrFail();
        $operation = OperationService::query()->firstOrFail();

        Livewire::actingAs($this->admin(), 'admin')->test(CreateOperationService::class)
            ->fillForm(['title' => 'Trùng đường dẫn', 'slug' => $taken->slug, 'is_active' => true])
            ->call('create')
            ->assertHasFormErrors(['slug']);

        Livewire::actingAs($this->admin(), 'admin')->test(CreateService::class)
            ->fillForm(['title' => 'Trùng đường dẫn', 'slug' => $operation->slug, 'is_active' => true])
            ->call('create')
            ->assertHasFormErrors(['slug']);
    }

    public function test_admin_created_operation_service_has_a_public_page(): void
    {
        $slug = 'van-hanh-thu-'.Str::lower(Str::random(6));

        Livewire::actingAs($this->admin(), 'admin')->test(CreateOperationService::class)
            ->fillForm([
                'title' => 'Vận hành thử',
                'slug' => $slug,
                'scope' => [['icon' => 'check', 'title' => 'Kiểm tra định kỳ', 'text' => 'Mỗi tuần một lần']],
                'process' => [['step' => '01', 'title' => 'Khảo sát', 'text' => 'Rà soát hiện trạng']],
                'is_active' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->get(route('services.detail', $slug))->assertOk()
            ->assertSee('Vận hành thử')
            ->assertSee('Kiểm tra định kỳ')
            ->assertSee('Khảo sát');
        $this->get(route('services.overview'))->assertOk()->assertSee('Vận hành thử');
    }

    private function admin(): User
    {
        return User::query()->whereHas('roles', fn ($query) => $query->where('name', 'super_admin'))->firstOrFail();
    }
}
