<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\Project;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class PortfolioFeedTest extends TestCase
{
    use DatabaseTransactions;

    public function test_projects_feed_lists_only_active_featured_projects(): void
    {
        $featured = Project::query()->create(['title' => 'Du an noi bat feed', 'is_featured' => true, 'is_active' => true, 'year' => 2026]);
        Project::query()->create(['title' => 'Du an thuong feed', 'is_featured' => false, 'is_active' => true]);
        Project::query()->create(['title' => 'Du an an feed', 'is_featured' => true, 'is_active' => false]);

        $slugs = collect($this->getJson('/api/portfolio/v1/projects')
            ->assertOk()
            ->assertJsonStructure(['site' => ['name', 'url', 'projects_url', 'posts_url'], 'projects'])
            ->json('projects'))->pluck('slug');

        $this->assertTrue($slugs->contains($featured->slug));
        $this->assertFalse($slugs->contains(Project::query()->where('title', 'Du an thuong feed')->value('slug')));
        $this->assertFalse($slugs->contains(Project::query()->where('title', 'Du an an feed')->value('slug')));
    }

    public function test_services_and_pricing_feeds_expose_public_data(): void
    {
        $this->getJson('/api/portfolio/v1/services')->assertOk()->assertJsonStructure(['services' => [['id', 'title', 'description']]]);
        $this->getJson('/api/portfolio/v1/pricing')->assertOk()
            ->assertJsonStructure(['pricing' => [['id', 'group', 'name', 'price_prefix', 'price', 'price_suffix', 'features']]]);
    }

    public function test_posts_feed_lists_only_published_featured_posts(): void
    {
        $featured = Post::query()->create(['title' => 'Bai noi bat feed', 'is_featured' => true, 'is_published' => true, 'published_at' => now()->subDay(), 'content' => '<p>Noi dung</p>']);
        Post::query()->create(['title' => 'Bai thuong feed', 'is_featured' => false, 'is_published' => true, 'published_at' => now()->subDay(), 'content' => '<p>x</p>']);
        Post::query()->create(['title' => 'Bai nhap feed', 'is_featured' => true, 'is_published' => false, 'content' => '<p>x</p>']);

        $slugs = collect($this->getJson('/api/portfolio/v1/posts')->assertOk()->json('posts'))->pluck('slug');

        $this->assertTrue($slugs->contains($featured->slug));
        $this->assertSame(1, $slugs->intersect([
            $featured->slug,
            Post::query()->where('title', 'Bai thuong feed')->value('slug'),
            Post::query()->where('title', 'Bai nhap feed')->value('slug'),
        ])->count());
    }
}
