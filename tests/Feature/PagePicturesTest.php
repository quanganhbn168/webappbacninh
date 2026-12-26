<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\Project;
use App\Models\Service;
use App\Models\Template;
use Awcodes\Curator\Models\Media;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PagePicturesTest extends TestCase
{
    use DatabaseTransactions;

    private function media(string $path): Media
    {
        return Media::query()->create([
            'disk' => 'public', 'visibility' => 'public', 'name' => pathinfo($path, PATHINFO_FILENAME), 'path' => $path,
            'width' => 1200, 'height' => 750, 'size' => 1000, 'type' => 'image/webp', 'ext' => 'webp',
        ]);
    }

    /** The object in the hero of a page: exactly one, in two sizes that are both on disk. */
    private function assertHeroObject(string $url): void
    {
        $html = $this->get($url)->assertOk()->getContent();

        $this->assertSame(1, preg_match('#<div class="page-hero__art page-hero__art--object".*?</div>#s', $html, $art), 'No object on '.$url);
        preg_match_all('#/(images/objects/[a-z0-9-]+\.webp)#', $art[0], $pictures);
        $pictures = array_unique($pictures[1]);
        $this->assertCount(2, $pictures, $url);
        foreach ($pictures as $picture) {
            $this->assertFileExists(public_path($picture), $url);
        }
    }

    public function test_every_fixed_page_has_its_object(): void
    {
        $pages = ['/dich-vu', '/dich-vu/thiet-ke-website', '/dich-vu/hosting', '/kho-giao-dien', '/bang-gia', '/kien-thuc', '/cong-cu', '/lien-he', '/gioi-thieu', '/hop-tac-agency',
            '/chinh-sach-bao-mat', '/dieu-khoan-su-dung', '/chinh-sach-bao-hanh', '/quy-trinh-thanh-toan'];

        foreach ($pages as $page) {
            $this->assertHeroObject($page);
        }
    }

    public function test_every_service_has_its_object_until_a_picture_is_chosen(): void
    {
        Service::query()->update(['image_id' => null]);
        // A service sold by a landing page shows that page, which has a hero of its own.
        $services = Service::query()->where('is_active', true)->where('is_landing', true)->whereDoesntHave('landingPage')->get();

        $this->assertNotEmpty($services);
        foreach ($services as $service) {
            $this->assertHeroObject($service->url);
        }

        $services[0]->update(['image_id' => $this->media('anh-chon-tay.webp')->id]);
        $this->assertStringNotContainsString('page-hero__art--object', $this->get($services[0]->url)->assertOk()->getContent());
    }

    public function test_a_design_without_a_screenshot_shows_a_cover_of_its_own(): void
    {
        $design = Template::query()->where('is_active', true)->firstOrFail();
        $design->update(['image_id' => null, 'gallery' => []]);
        $html = $this->get($design->url)->assertOk()->getContent();
        $this->assertStringContainsString('theme-cover--large', $html);

        $design->update(['image_id' => $this->media('anh-mau-that.webp')->id]);
        $this->assertStringNotContainsString('theme-cover--large', $this->get($design->url)->assertOk()->getContent());
    }

    public function test_the_borrowed_pictures_come_down_and_chosen_ones_stay(): void
    {
        Storage::fake('public');
        $borrowed = $this->media('project-tour-0a1b2c3d.webp');
        $hashed = $this->media('8bb3ac25'.str_repeat('0', 56).'-9.webp');
        $chosen = $this->media('project-tour-cua-khach.webp');
        $politician = $this->media('hgtrip-1-65ac7f12.webp');

        [$service, $otherService] = Service::query()->limit(2)->get()->all();
        $service->update(['image_id' => $borrowed->id, 'secondary_image_id' => $chosen->id]);
        $otherService->update(['image_id' => $chosen->id, 'secondary_image_id' => $hashed->id]);

        [$design, $otherDesign] = Template::query()->limit(2)->get()->all();
        $design->update(['image_id' => $hashed->id, 'gallery' => [$borrowed->id, $chosen->id]]);
        $otherDesign->update(['image_id' => $chosen->id, 'gallery' => [$chosen->id]]);

        $post = Post::query()->where('slug', 'seo-nen-tang-gom-nhung-gi')->firstOrFail();
        $post->update(['featured_media_id' => $borrowed->id]);
        $otherPost = Post::query()->where('slug', 'bao-tri-website-dinh-ky-gom-nhung-gi')->firstOrFail();
        $otherPost->update(['featured_media_id' => $chosen->id]);

        $project = Project::query()->firstOrFail();
        $project->update(['image_id' => $politician->id, 'gallery' => [$politician->id, $chosen->id]]);

        $migration = require database_path('migrations/2026_12_26_000003_take_down_the_borrowed_pictures.php');
        $migration->up();

        $this->assertSame([null, $chosen->id], [$service->refresh()->image_id, $service->secondary_image_id]);
        $this->assertSame([$chosen->id, null], [$otherService->refresh()->image_id, $otherService->secondary_image_id]);
        $this->assertSame([null, [$chosen->id]], [$design->refresh()->image_id, $design->gallery]);
        $this->assertSame([$chosen->id, [$chosen->id]], [$otherDesign->refresh()->image_id, $otherDesign->gallery]);
        $this->assertStringStartsWith('kinh-lup-', Media::query()->findOrFail($post->refresh()->featured_media_id)->path);
        $this->assertSame($chosen->id, $otherPost->refresh()->featured_media_id);
        $this->assertStringStartsWith('hgtrip-top-', Media::query()->findOrFail($project->refresh()->image_id)->path);
        $this->assertSame([$project->image_id, $chosen->id], $project->gallery);
        $this->assertSame(4, Media::query()->whereKey([$borrowed->id, $hashed->id, $chosen->id, $politician->id])->count());
    }
}
