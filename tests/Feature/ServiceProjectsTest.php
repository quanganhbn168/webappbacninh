<?php

namespace Tests\Feature;

use App\Filament\Resources\Projects\Pages\EditProject;
use App\Models\OperationService;
use App\Models\Project;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class ServiceProjectsTest extends TestCase
{
    use DatabaseTransactions;

    public function test_a_service_page_lists_the_projects_marked_for_it(): void
    {
        $suffix = Str::lower(Str::random(8));
        $service = Service::create(['title' => 'Dịch vụ '.$suffix, 'slug' => 'dv-'.$suffix, 'is_landing' => true, 'is_active' => true]);

        // Nothing marked yet: featured work is shown, without claiming it belongs to this service.
        $this->get($service->url)->assertOk()
            ->assertSee('Dự án chúng tôi đã triển khai')
            ->assertDontSee('Dự án đã làm cho dịch vụ này');

        $project = Project::create(['title' => 'Dự án riêng '.$suffix, 'slug' => 'du-an-'.$suffix, 'is_active' => true, 'is_featured' => false]);
        $service->projects()->attach($project);

        $this->get($service->url)->assertOk()
            ->assertSee('Dự án đã làm cho dịch vụ này')
            ->assertSee('href="'.$project->url.'"', false);

        $project->update(['is_active' => false]);
        $this->get($service->url)->assertDontSee('href="'.$project->url.'"', false);
    }

    public function test_every_entry_of_the_page_menu_leads_to_a_block_on_the_page(): void
    {
        $pages = [
            Service::query()->active()->where('slug', 'website-doanh-nghiep')->firstOrFail()->url,
            OperationService::query()->active()->where('slug', 'hosting-bao-tri-website')->firstOrFail()->url,
        ];

        foreach ($pages as $url) {
            $html = $this->get($url)->assertOk()->getContent();
            $this->assertSame(1, preg_match('#<nav class="service-aside__nav"[^>]*>(.*?)</nav>#s', $html, $nav), $url);
            preg_match_all('/href="#([^"]+)"/', $nav[1], $links);

            $this->assertGreaterThanOrEqual(5, count($links[1]), $url);
            foreach ($links[1] as $id) {
                $this->assertSame(1, substr_count($html, ' id="'.$id.'"'), $url.' #'.$id);
            }
        }
    }

    public function test_the_admin_marks_a_project_for_both_kinds_of_service(): void
    {
        $admin = User::query()->whereHas('roles', fn ($query) => $query->where('name', 'super_admin'))->firstOrFail();
        $project = Project::query()->firstOrFail();
        $service = Service::query()->active()->firstOrFail();
        $operation = OperationService::query()->active()->firstOrFail();

        Livewire::actingAs($admin, 'admin')->test(EditProject::class, ['record' => $project->getRouteKey()])
            ->fillForm(['services' => [$service->id], 'operationServices' => [$operation->id]])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame([$service->id], $project->services()->pluck('services.id')->all());
        $this->assertSame([$operation->id], $project->operationServices()->pluck('operation_services.id')->all());
        $this->get($operation->url)->assertSee('href="'.$project->url.'"', false);
    }
}
