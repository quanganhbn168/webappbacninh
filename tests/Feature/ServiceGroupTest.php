<?php

namespace Tests\Feature;

use App\Filament\Resources\ServiceGroups\Pages\ManageServiceGroups;
use App\Models\OperationService;
use App\Models\Service;
use App\Models\ServiceGroup;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class ServiceGroupTest extends TestCase
{
    use DatabaseTransactions;

    private function admin(): User
    {
        return User::query()->whereHas('roles', fn ($query) => $query->where('name', 'super_admin'))->firstOrFail();
    }

    /** The markup of one group on the services page. */
    private function block(string $slug): string
    {
        $html = $this->get('/dich-vu')->assertOk()->getContent();
        $found = preg_match('#<section[^>]* id="'.preg_quote($slug, '#').'">.*?</section>#s', $html, $match);

        return $found ? $match[0] : '';
    }

    public function test_a_group_made_in_the_admin_heads_its_services_of_both_kinds(): void
    {
        $suffix = Str::lower(Str::random(8));

        Livewire::actingAs($this->admin(), 'admin')->test(ManageServiceGroups::class)
            ->callAction('create', ['name' => 'Nhóm thử '.$suffix, 'description' => 'Mô tả '.$suffix, 'order' => 9, 'is_active' => true])
            ->assertHasNoFormErrors();
        $group = ServiceGroup::query()->where('name', 'Nhóm thử '.$suffix)->firstOrFail();

        // A group without services has no place on the page yet.
        $this->assertSame('', $this->block($group->slug));

        $service = Service::create(['title' => 'Dịch vụ '.$suffix, 'slug' => 'dv-'.$suffix, 'is_active' => true, 'service_group_id' => $group->id]);
        $operation = OperationService::query()->active()->firstOrFail();
        $operation->update(['service_group_id' => $group->id]);

        $block = $this->block($group->slug);
        $this->assertStringContainsString('Nhóm thử '.$suffix, $block);
        $this->assertStringContainsString('Mô tả '.$suffix, $block);
        $this->assertStringContainsString('href="'.$service->url.'"', $block);
        $this->assertStringContainsString('href="'.$operation->url.'"', $block);
        $this->assertStringNotContainsString('href="'.route('hosting').'"', $block);

        $group->update(['with_hosting_card' => true]);
        $this->assertStringContainsString('href="'.route('hosting').'"', $this->block($group->slug));

        $group->update(['is_active' => false]);
        $this->assertSame('', $this->block($group->slug));
    }

    public function test_a_group_that_still_has_services_cannot_be_deleted(): void
    {
        $used = ServiceGroup::query()->where('slug', 'thiet-ke-website')->firstOrFail();
        $empty = ServiceGroup::create(['name' => 'Nhóm trống']);

        Livewire::actingAs($this->admin(), 'admin')->test(ManageServiceGroups::class)
            ->assertTableActionHidden('delete', $used)
            ->assertTableActionVisible('delete', $empty);
    }

    public function test_new_services_get_the_usual_group_and_its_theme_button(): void
    {
        $suffix = Str::lower(Str::random(8));
        $service = Service::create(['title' => 'Dịch vụ '.$suffix, 'slug' => 'dv-'.$suffix, 'is_landing' => true, 'is_active' => true]);

        $this->assertSame('thiet-ke-website', $service->group->slug);
        $hero = fn (): string => Str::between($this->get($service->url)->assertOk()->getContent(), '<h1', '</section>');
        $this->assertStringContainsString('Xem kho giao diện', $hero());

        $service->group->update(['shows_themes' => false]);
        $this->assertStringNotContainsString('Xem kho giao diện', $hero());
        $this->assertStringContainsString('Xem bảng giá', $hero());
    }
}
