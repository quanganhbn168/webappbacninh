<?php

namespace App\Http\Controllers\Api;

use App\Domain\Analytics\AnalyticsReports;
use App\Domain\Analytics\Period;
use App\Http\Controllers\Controller;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\PricingPlan;
use App\Models\Slug;
use App\Models\User;
use Awcodes\Curator\Models\Media;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Throwable;

/**
 * Restricted Draft-First REST API for the seo-content-factory pipeline.
 * Exposes read-only inventory/analytics, SHA-256 deduplicated Curator media upload,
 * QC-audited draft creation, and revision-backed updates. Never exposes DELETE.
 */
final class SeoBridgeController extends Controller
{
    public function inventory(): JsonResponse
    {
        $reservedSlugs = Slug::query()
            ->where('reference_type', '!=', Post::class)
            ->pluck('key')
            ->values();

        $categories = PostCategory::query()
            ->active()
            ->get(['id', 'slug', 'name']);

        $pricingPlans = PricingPlan::query()
            ->active()
            ->with('group:id,name,slug')
            ->get()
            ->map(fn (PricingPlan $plan): array => [
                'id' => $plan->id,
                'group' => $plan->group?->name,
                'group_slug' => $plan->group?->slug,
                'name' => $plan->name,
                'price_label' => $plan->priceText(),
            ])
            ->values();

        $posts = Post::query()
            ->with('category:id,slug,name')
            ->latest('id')
            ->get()
            ->map(fn (Post $post): array => [
                'id' => $post->id,
                'bn_code' => $post->data['bn_code'] ?? null,
                'slug' => $post->slug,
                'url' => $post->url,
                'title' => $post->title,
                'category_slug' => $post->category?->slug,
                'is_published' => (bool) $post->is_published,
                'published_at' => $post->published_at?->toIso8601String(),
                'updated_at' => $post->updated_at?->toIso8601String(),
                'qc_certificate_sha256' => $post->data['qc_audit']['article_sha256'] ?? null,
                'state_sha256' => $this->stateHash($post),
            ])
            ->values();

        return response()->json([
            'domain' => rtrim((string) config('app.url'), '/'),
            'generated_at' => now()->toIso8601String(),
            'categories' => $categories,
            'pricing_plans' => $pricingPlans,
            'reserved_slugs' => $reservedSlugs,
            'posts' => $posts,
        ]);
    }

    public function analyticsSnapshot(Request $request, AnalyticsReports $reports): JsonResponse
    {
        $requestedDays = (int) $request->integer('days', 28);
        $days = in_array($requestedDays, [7, 28, 90], true) ? $requestedDays : 28;

        $ga4Period = Period::forGa4($days);
        $gscPeriod = Period::forSearchConsole($days);

        $ga4Error = null;
        $gscError = null;
        $ga4Totals = null;
        $ga4TopPages = [];
        $ga4Channels = [];
        $gscTotals = null;
        $gscTopQueries = [];
        $gscTopPages = [];
        $gscOpportunities = [];

        if ($reports->ga4Configured()) {
            try {
                $ga4Totals = $reports->ga4Totals($ga4Period);
                $ga4TopPages = $reports->ga4TopPages($ga4Period, 50);
                $ga4Channels = $reports->ga4Channels($ga4Period);
            } catch (Throwable $e) {
                $ga4Error = $e->getMessage();
            }
        }

        if ($reports->searchConsoleConfigured()) {
            try {
                $gscTotals = $reports->searchTotals($gscPeriod);
                $gscTopQueries = $reports->searchTopQueries($gscPeriod, 100);
                $gscTopPages = $reports->searchTopPages($gscPeriod, 100);
                $gscOpportunities = $reports->searchOpportunities($gscPeriod, 50);
            } catch (Throwable $e) {
                $gscError = $e->getMessage();
            }
        }

        return response()->json([
            'days' => $days,
            'ga4_configured' => $reports->ga4Configured(),
            'gsc_configured' => $reports->searchConsoleConfigured(),
            'ga4_error' => $ga4Error,
            'gsc_error' => $gscError,
            'ga4_totals' => $ga4Totals,
            'ga4_top_pages' => $ga4TopPages,
            'ga4_channels' => $ga4Channels,
            'gsc_totals' => $gscTotals,
            'gsc_top_queries' => $gscTopQueries,
            'gsc_top_pages' => $gscTopPages,
            'gsc_opportunities' => $gscOpportunities,
        ]);
    }

    public function uploadMedia(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'file' => ['required', 'file', 'image', 'mimes:png,jpg,jpeg,webp', 'max:4096'],
            'alt' => ['required', 'string', 'min:5', 'max:255'],
            'title' => ['nullable', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:160'],
        ]);

        $file = $request->file('file');
        $raw = (string) file_get_contents($file->getRealPath());
        $hash8 = substr(hash('sha256', $raw), 0, 8);
        $ext = strtolower($file->getClientOriginalExtension() ?: 'png');
        $base = Str::slug($validated['slug'] ?? pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)) ?: 'seo-image';
        $target = "{$base}-{$hash8}.{$ext}";

        $disk = Storage::disk('public');
        if (! $disk->exists($target)) {
            $disk->put($target, $raw);
        }

        $imageInfo = @getimagesize($file->getRealPath());
        $width = is_array($imageInfo) ? (int) $imageInfo[0] : null;
        $height = is_array($imageInfo) ? (int) $imageInfo[1] : null;
        $mime = is_array($imageInfo) && isset($imageInfo['mime'])
            ? (string) $imageInfo['mime']
            : (string) ($file->getMimeType() ?: 'image/png');

        $media = Media::query()->firstOrCreate(
            ['disk' => 'public', 'path' => $target],
            [
                'visibility' => 'public',
                'name' => pathinfo($target, PATHINFO_FILENAME),
                'ext' => $ext,
                'type' => $mime,
                'width' => $width,
                'height' => $height,
                'size' => strlen($raw),
                'alt' => $validated['alt'],
                'title' => $validated['title'] ?? $validated['alt'],
            ]
        );

        return response()->json([
            'media_id' => $media->id,
            'path' => $media->path,
            'url' => $media->url,
            'alt' => $media->alt,
            'width' => $media->width,
            'height' => $media->height,
        ], 201);
    }

    public function storePost(Request $request): JsonResponse
    {
        $v = $request->validate([
            'bn_code' => ['required', 'string', 'max:32'],
            'slug' => ['required', 'string', 'max:180', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/'],
            'category_slug' => ['required', 'string', 'exists:post_categories,slug'],
            'title' => ['required', 'string', 'max:255'],
            'summary' => ['required', 'string', 'max:1000'],
            'content_html' => ['required', 'string', 'min:200'],
            'faqs' => ['nullable', 'array'],
            'featured_media_id' => ['nullable', 'integer', Rule::exists(Media::class, 'id')],
            'og_media_id' => ['nullable', 'integer', Rule::exists(Media::class, 'id')],
            'meta_title' => ['required', 'string', 'max:70'],
            'meta_description' => ['required', 'string', 'max:175'],
            'meta_keywords' => ['nullable', 'string', 'max:255'],
            'is_published' => ['nullable', 'boolean'],
            'qc_audit' => ['required', 'array'],
            'qc_audit.policy_lock_sha256' => ['required', 'string', 'min:16'],
            'qc_audit.article_sha256' => ['required', 'string', 'min:16'],
            'qc_audit.challenger_score' => ['required', 'integer', 'min:85', 'max:100'],
            'qc_audit.challenger_hard_fails' => ['required', 'integer', 'max:0'],
        ]);

        if (Slug::query()->where('key', $v['slug'])->exists() || Post::query()->where('slug', $v['slug'])->exists()) {
            return response()->json([
                'message' => 'Slug đã tồn tại trên hệ thống; hãy dùng PATCH /api/seo-bridge/v1/posts/{slug} để cập nhật có lưu revision.',
            ], 409);
        }

        $category = PostCategory::query()->where('slug', $v['category_slug'])->firstOrFail();
        $allowPublish = (bool) config('services.seo_bridge.allow_auto_publish', false);
        $defaultAuthorId = (int) config('services.seo_bridge.default_author_id', 1);
        $authorId = User::query()->whereKey($defaultAuthorId)->exists()
            ? $defaultAuthorId
            : User::query()->value('id');

        $post = Post::query()->create([
            'category_id' => $category->id,
            'user_id' => $authorId,
            'title' => $v['title'],
            'slug' => $v['slug'],
            'summary' => $v['summary'],
            'content' => $v['content_html'],
            'faqs' => $this->normalizeFaqs($v['faqs'] ?? []),
            'featured_media_id' => $v['featured_media_id'] ?? null,
            'og_media_id' => $v['og_media_id'] ?? ($v['featured_media_id'] ?? null),
            'meta_title' => $v['meta_title'],
            'meta_description' => $v['meta_description'],
            'meta_keywords' => $v['meta_keywords'] ?? null,
            'is_published' => $allowPublish ? (bool) ($v['is_published'] ?? false) : false,
            'data' => [
                'bn_code' => $v['bn_code'],
                'qc_audit' => $v['qc_audit'],
                'imported_via' => 'seo-content-factory',
            ],
        ]);

        return response()->json([
            'id' => $post->id,
            'slug' => $post->slug,
            'url' => $post->url,
            'is_published' => (bool) $post->is_published,
            'state_sha256' => $this->stateHash($post->fresh()),
        ], 201);
    }

    public function updatePost(string $slug, Request $request): JsonResponse
    {
        $post = Post::query()->where('slug', $slug)->firstOrFail();

        $v = $request->validate([
            'change_reason' => ['required', 'string', 'min:15', 'max:500'],
            'title' => ['sometimes', 'string', 'max:255'],
            'summary' => ['sometimes', 'string', 'max:1000'],
            'content_html' => ['sometimes', 'string', 'min:200'],
            'faqs' => ['sometimes', 'array'],
            'featured_media_id' => ['sometimes', 'nullable', 'integer', Rule::exists(Media::class, 'id')],
            'og_media_id' => ['sometimes', 'nullable', 'integer', Rule::exists(Media::class, 'id')],
            'meta_title' => ['sometimes', 'string', 'max:70'],
            'meta_description' => ['sometimes', 'string', 'max:175'],
            'meta_keywords' => ['sometimes', 'nullable', 'string', 'max:255'],
            'qc_audit' => ['required', 'array'],
            'qc_audit.policy_lock_sha256' => ['required', 'string', 'min:16'],
            'qc_audit.article_sha256' => ['required', 'string', 'min:16'],
            'qc_audit.challenger_score' => ['required', 'integer', 'min:85', 'max:100'],
            'qc_audit.challenger_hard_fails' => ['required', 'integer', 'max:0'],
        ]);

        $data = is_array($post->data) ? $post->data : [];
        $revisions = is_array($data['seo_revisions'] ?? null) ? $data['seo_revisions'] : [];
        $revisions[] = [
            'saved_at' => now()->toIso8601String(),
            'reason' => $v['change_reason'],
            'title' => $post->title,
            'summary' => $post->summary,
            'meta_title' => $post->meta_title,
            'meta_description' => $post->meta_description,
            'meta_keywords' => $post->meta_keywords,
            'featured_media_id' => $post->featured_media_id,
            'og_media_id' => $post->og_media_id,
            'content' => $post->content,
            'faqs' => $post->faqs,
        ];
        $data['seo_revisions'] = array_slice($revisions, -10);
        $data['qc_audit'] = $v['qc_audit'];

        $updates = ['data' => $data];
        if (array_key_exists('title', $v)) {
            $updates['title'] = $v['title'];
        }
        if (array_key_exists('summary', $v)) {
            $updates['summary'] = $v['summary'];
        }
        if (array_key_exists('content_html', $v)) {
            $updates['content'] = $v['content_html'];
        }
        if (array_key_exists('faqs', $v)) {
            $updates['faqs'] = $this->normalizeFaqs($v['faqs']);
        }
        if (array_key_exists('featured_media_id', $v)) {
            $updates['featured_media_id'] = $v['featured_media_id'];
        }
        if (array_key_exists('og_media_id', $v)) {
            $updates['og_media_id'] = $v['og_media_id'];
        }
        if (array_key_exists('meta_title', $v)) {
            $updates['meta_title'] = $v['meta_title'];
        }
        if (array_key_exists('meta_description', $v)) {
            $updates['meta_description'] = $v['meta_description'];
        }
        if (array_key_exists('meta_keywords', $v)) {
            $updates['meta_keywords'] = $v['meta_keywords'];
        }

        $post->fill($updates)->save();

        return response()->json([
            'id' => $post->id,
            'slug' => $post->slug,
            'url' => $post->url,
            'revisions_count' => count($data['seo_revisions']),
            'state_sha256' => $this->stateHash($post->fresh()),
        ]);
    }

    /**
     * Fingerprint of everything an update replaces. SEO Factory compares it with the one from its
     * last push, so it never updates a post by itself after someone edited it here. Publishing
     * the post does not change it.
     */
    private function stateHash(Post $post): string
    {
        return hash('sha256', (string) json_encode([
            $post->title,
            $post->summary,
            $post->content,
            $post->faqs,
            $post->featured_media_id,
            $post->og_media_id,
            $post->meta_title,
            $post->meta_description,
            $post->meta_keywords,
        ]));
    }

    /**
     * Normalizes incoming FAQ pairs into the site's native `['q' => ..., 'a' => ...]` schema.
     *
     * @param  array<int, mixed>  $faqs
     * @return array<int, array{q: string, a: string}>
     */
    private function normalizeFaqs(array $faqs): array
    {
        $normalized = [];
        foreach ($faqs as $item) {
            if (! is_array($item)) {
                continue;
            }
            $q = trim((string) ($item['q'] ?? $item['question'] ?? ''));
            $a = trim((string) ($item['a'] ?? $item['answer'] ?? ''));
            if ($q !== '' && $a !== '') {
                $normalized[] = ['q' => $q, 'a' => $a];
            }
        }

        return $normalized;
    }
}
