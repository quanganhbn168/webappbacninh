<?php

namespace Tests\Feature;

use App\Filament\Resources\Projects\Pages\EditProject;
use App\Models\Project;
use App\Models\Service;
use App\Models\ServiceGroup;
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
        $group = ServiceGroup::create(['name' => 'Nhóm '.$suffix, 'is_active' => true]);
        $service = Service::create(['title' => 'Dịch vụ '.$suffix, 'slug' => 'dv-'.$suffix, 'is_landing' => true, 'is_active' => true, 'service_group_id' => $group->id]);
        $sibling = Service::create(['title' => 'Dịch vụ cạnh '.$suffix, 'slug' => 'dv-canh-'.$suffix, 'is_landing' => true, 'is_active' => true, 'service_group_id' => $group->id]);
        $project = fn (string $name): Project => Project::create(['title' => $name.' '.$suffix, 'slug' => Str::slug($name).'-'.$suffix, 'is_active' => true, 'is_featured' => false]);

        // Nothing marked in the whole category: featured work, without claiming it belongs here.
        $this->assertSame('Dự án chúng tôi đã triển khai', $this->projectBlock($service)['title']);

        // A project of a neighbour in the category comes before featured work of another kind.
        $near = $project('Dự án cạnh');
        $sibling->projects()->attach($near);
        $this->assertSame(['title' => 'Dự án nhóm '.$suffix.' đã triển khai', 'links' => [$near->url]], $this->projectBlock($service));

        $own = $project('Dự án riêng');
        $service->projects()->attach($own);
        $this->assertSame(['title' => 'Dự án đã làm cho dịch vụ này', 'links' => [$own->url]], $this->projectBlock($service));

        $own->update(['is_active' => false]);
        $this->assertSame([$near->url], $this->projectBlock($service)['links']);
    }

    /** @return array{title: string, links: array<int, string>} the block of projects on the page of a service */
    private function projectBlock(Service $service): array
    {
        $html = $this->get($service->url)->assertOk()->getContent();
        $this->assertSame(1, preg_match('#<section[^>]* id="du-an">(.*?)</section>#s', $html, $block));
        $this->assertSame(1, preg_match('#<h2[^>]*>(.*?)</h2>#s', $block[1], $title));
        preg_match_all('#<h3><a href="([^"]+)"#', $block[1], $links);

        return ['title' => trim(html_entity_decode($title[1])), 'links' => $links[1]];
    }

    public function test_every_entry_of_the_page_menu_leads_to_a_block_on_the_page(): void
    {
        $pages = [
            Service::query()->active()->where('slug', 'website-doanh-nghiep')->firstOrFail()->url,
            Service::query()->active()->where('slug', 'hosting-bao-tri-website')->firstOrFail()->url,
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

    public function test_the_admin_marks_a_project_for_several_services(): void
    {
        $admin = User::query()->whereHas('roles', fn ($query) => $query->where('name', 'super_admin'))->firstOrFail();
        $project = Project::query()->firstOrFail();
        $service = Service::query()->active()->firstOrFail();
        $care = Service::query()->active()->where('slug', 'hosting-bao-tri-website')->firstOrFail();

        Livewire::actingAs($admin, 'admin')->test(EditProject::class, ['record' => $project->getRouteKey()])
            ->fillForm(['services' => [$service->id, $care->id]])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertEqualsCanonicalizing([$service->id, $care->id], $project->services()->pluck('services.id')->all());
        $this->get($care->url)->assertSee('href="'.$project->url.'"', false);
    }
}
