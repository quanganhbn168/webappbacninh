<?php

namespace Tests\Feature;

use App\Filament\Resources\Menus\Pages\ManageMenus;
use App\Filament\Resources\Services\Pages\EditService;
use App\Models\Service;
use App\Models\User;
use App\Support\Icons;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Livewire\Livewire;
use Tests\TestCase;

class IconPickerTest extends TestCase
{
    use DatabaseTransactions;

    public function test_the_drawings_are_served_for_the_pickers(): void
    {
        $response = $this->get(Icons::drawingsUrl())->assertOk()->assertHeader('Cache-Control');

        $this->assertStringContainsString('<svg', $response->json('layout-grid'));
        $this->assertCount(count(Icons::all()), $response->json());
    }

    public function test_icon_fields_show_the_drawing_and_never_ask_for_a_name(): void
    {
        $service = Service::query()->firstOrFail();
        $service->update(['icon' => 'layout-grid']);

        Livewire::actingAs($this->admin(), 'admin')->test(EditService::class, ['record' => $service->getRouteKey()])
            ->assertSee('class="icon-picker"', false)
            ->fillForm(['icon' => 'phone'])->call('save')->assertHasNoFormErrors()
            ->fillForm(['icon' => 'khong-co-icon-nay'])->call('save')->assertHasFormErrors(['icon']);

        $this->assertSame('phone', $service->fresh()->icon);

        $this->actingAs($this->admin(), 'admin')->get('/admin/menus')->assertOk()->assertDontSee('menu-icon-names');
    }

    public function test_the_menu_builder_uses_the_same_picker_for_a_sub_menu(): void
    {
        $page = Livewire::actingAs($this->admin(), 'admin')->test(ManageMenus::class);
        $index = collect($page->get('items'))->search(fn (array $item): bool => $item['children'] !== []);
        $this->assertNotFalse($index);

        $page->call('edit', $page->get("items.$index.children.0.key"))
            ->assertSee('class="icon-picker"', false)
            ->set("items.$index.children.0.icon", 'phone')
            ->assertSet('dirty', true);
    }

    private function admin(): User
    {
        return User::whereHas('roles', fn ($query) => $query->where('name', 'super_admin'))->firstOrFail();
    }
}
