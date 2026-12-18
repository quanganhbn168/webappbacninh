<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Post;
use App\Models\PricingPlan;
use App\Models\Project;
use App\Models\Service;
use Awcodes\Curator\Models\Media;
use Illuminate\Http\JsonResponse;

/**
 * Read-only feed of the featured projects and articles, for the personal portfolio to pull.
 * Everything here is already public on the website, so it needs no token.
 */
final class PortfolioFeedController extends Controller
{
    public function projects(): JsonResponse
    {
        $projects = Project::query()
            ->active()
            ->where('is_featured', true)
            ->with(['category', 'image', 'technologies'])
            ->orderBy('order')
            ->orderBy('id')
            ->get()
            ->map(fn (Project $project): array => [
                'id' => $project->id,
                'slug' => $project->slug,
                'title' => $project->title,
                'excerpt' => $project->excerpt,
                'category' => $project->category?->name,
                'client' => $project->client,
                'cost' => $project->cost,
                'year' => $project->year,
                'duration' => $project->duration,
                'link' => $project->link,
                'technologies' => $project->technologies->pluck('name')->values()->all(),
                'challenge_html' => $project->challenge_html,
                'solution_html' => $project->solution_html,
                'results' => array_values(array_filter((array) $project->results, 'filled')),
                'deliverables' => array_values(array_filter((array) $project->deliverables, 'filled')),
                'image' => $this->absolute($project->image?->url),
                'gallery' => $project->gallery_media
                    ->map(fn (Media $media): ?string => $this->absolute($media->url))
                    ->filter()->values()->all(),
                'url' => $project->url,
                'updated_at' => $project->updated_at?->toIso8601String(),
            ])
            ->values();

        return response()->json([
            'site' => $this->site(),
            'projects' => $projects,
        ]);
    }

    public function posts(): JsonResponse
    {
        $posts = Post::query()
            ->published()
            ->where('is_featured', true)
            ->with(['category', 'featuredMedia'])
            ->latest('published_at')
            ->limit(12)
            ->get()
            ->map(fn (Post $post): array => [
                'id' => $post->id,
                'slug' => $post->slug,
                'title' => $post->title,
                'summary' => $post->summary,
                'category' => $post->category?->name,
                'body_html' => $post->body_html,
                'image' => $this->absolute($post->featuredMedia?->url),
                'published_at' => $post->published_at?->toIso8601String(),
                'url' => $post->url,
                'updated_at' => ($post->content_updated_at ?? $post->updated_at)?->toIso8601String(),
            ])
            ->values();

        return response()->json([
            'site' => $this->site(),
            'posts' => $posts,
        ]);
    }

    public function services(): JsonResponse
    {
        $services = Service::query()
            ->active()
            ->get()
            ->map(fn (Service $service): array => [
                'id' => $service->id,
                'slug' => $service->slug,
                'title' => $service->card_title ?: $service->title,
                'description' => $service->card_text ?: $service->description,
                'url' => route('services.detail', $service->slug),
            ])
            ->values();

        return response()->json(['site' => $this->site(), 'services' => $services]);
    }

    public function pricing(): JsonResponse
    {
        $plans = PricingPlan::query()
            ->inTable()
            // Chỉ các nhóm là tab của bảng giá chung; nhóm bổ sung và add-on hosting thuộc trang riêng.
            ->whereHas('group', fn ($group) => $group->where('is_tab', true))
            ->with('group:id,name,slug,order')
            ->get()
            ->map(fn (PricingPlan $plan): array => [
                'id' => $plan->id,
                'group' => $plan->group?->name,
                'group_order' => $plan->group?->order,
                'name' => $plan->name,
                'summary' => $plan->summary,
                'price_prefix' => $plan->price_prefix,
                'price' => $plan->price,
                'price_suffix' => $plan->price_suffix,
                'features' => array_values(array_filter((array) $plan->features, 'filled')),
                'is_featured' => (bool) $plan->is_featured,
                'cta_label' => $plan->cta_label,
            ])
            ->values();

        return response()->json(['site' => $this->site(), 'pricing' => $plans]);
    }

    /** @return array{name: string, url: string, projects_url: string, posts_url: string} */
    private function site(): array
    {
        return [
            'name' => (string) config('app.name'),
            'url' => url('/'),
            'projects_url' => route('projects.index'),
            'posts_url' => route('articles.index'),
        ];
    }

    private function absolute(?string $url): ?string
    {
        if (blank($url)) {
            return null;
        }

        return str_starts_with($url, 'http') ? $url : url($url);
    }
}
