<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\PostCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class SeoBridgeApiTest extends TestCase
{
    use DatabaseTransactions;

    private string $token = 'test-seo-bridge-secret-token-64chars-0123456789abcdef0123456789ab';

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'services.seo_bridge.token' => $this->token,
            'services.seo_bridge.allow_auto_publish' => false,
        ]);
    }

    public function test_returns_503_when_token_is_not_configured_and_401_on_bad_token(): void
    {
        config(['services.seo_bridge.token' => '']);
        $this->getJson('/api/seo-bridge/v1/inventory')->assertStatus(503);

        config(['services.seo_bridge.token' => $this->token]);
        $this->getJson('/api/seo-bridge/v1/inventory')->assertUnauthorized();
        $this->withToken('wrong-token')->getJson('/api/seo-bridge/v1/inventory')->assertUnauthorized();
    }

    public function test_inventory_returns_categories_pricing_and_posts(): void
    {
        $response = $this->withToken($this->token)
            ->getJson('/api/seo-bridge/v1/inventory')
            ->assertOk()
            ->assertJsonStructure([
                'domain',
                'generated_at',
                'categories',
                'pricing_plans',
                'reserved_slugs',
                'posts',
            ]);

        $this->assertIsArray($response->json('posts'));
    }

    public function test_media_upload_stores_and_deduplicates_curator_media_by_sha256(): void
    {
        Storage::fake('public');
        $file1 = UploadedFile::fake()->image('demo-seo-cover.png', 1600, 900);

        $first = $this->withToken($this->token)
            ->post('/api/seo-bridge/v1/media', [
                'file' => $file1,
                'alt' => 'Ảnh minh họa kiến trúc SEO chuẩn kỹ thuật',
                'slug' => 'demo-seo-cover',
            ], ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJsonStructure(['media_id', 'path', 'url', 'alt', 'width', 'height']);

        $second = $this->withToken($this->token)
            ->post('/api/seo-bridge/v1/media', [
                'file' => $file1,
                'alt' => 'Ảnh minh họa kiến trúc SEO chuẩn kỹ thuật',
                'slug' => 'demo-seo-cover',
            ], ['Accept' => 'application/json'])
            ->assertCreated();

        $this->assertSame($first->json('media_id'), $second->json('media_id'));
        $this->assertSame($first->json('path'), $second->json('path'));
    }

    public function test_store_post_enforces_qc_audit_draft_first_conflict_and_revision_patch(): void
    {
        $author = User::query()->first() ?? User::factory()->create();
        config(['services.seo_bridge.default_author_id' => $author->id]);

        $catSlug = 'cat-seo-test-'.Str::lower(Str::random(6));
        PostCategory::create([
            'name' => 'Danh mục kiểm thử SEO',
            'slug' => $catSlug,
            'is_active' => true,
        ]);

        $slug = 'bai-kiem-thu-seo-bridge-'.Str::lower(Str::random(6));
        $longHtml = '<h2>Kiến trúc Laravel chuẩn SEO</h2><p>'.str_repeat('Nội dung kỹ thuật chuyên sâu cho doanh nghiệp tại Bắc Ninh. ', 15).'</p>';

        // Rejects low challenger score (< 85)
        $this->withToken($this->token)
            ->postJson('/api/seo-bridge/v1/posts', [
                'bn_code' => 'BN999',
                'slug' => $slug,
                'category_slug' => $catSlug,
                'title' => 'Bài kiểm thử SEO Bridge không đủ điểm QC',
                'summary' => 'Tóm tắt kiểm thử.',
                'content_html' => $longHtml,
                'meta_title' => 'Tiêu đề meta kiểm thử SEO Bridge',
                'meta_description' => 'Mô tả meta kiểm thử dài chuẩn SEO giúp xác minh cơ chế chặn bài chưa đạt chuẩn phản biện độc lập.',
                'qc_audit' => [
                    'policy_lock_sha256' => str_repeat('a', 64),
                    'article_sha256' => str_repeat('b', 64),
                    'challenger_score' => 70,
                    'challenger_hard_fails' => 0,
                ],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['qc_audit.challenger_score']);

        // Upload a real Curator media first so featured_media_id validation is tested against Curator's actual table
        Storage::fake('public');
        $mediaResp = $this->withToken($this->token)
            ->post('/api/seo-bridge/v1/media', [
                'file' => UploadedFile::fake()->image('post-cover.png', 1600, 900),
                'alt' => 'Ảnh bìa bài kiểm thử SEO Bridge',
                'slug' => 'post-cover',
            ], ['Accept' => 'application/json'])
            ->assertCreated();
        $mediaId = (int) $mediaResp->json('media_id');

        // Creates post in Draft mode even if caller requests is_published = true
        $created = $this->withToken($this->token)
            ->postJson('/api/seo-bridge/v1/posts', [
                'bn_code' => 'BN999',
                'slug' => $slug,
                'category_slug' => $catSlug,
                'title' => 'Bài kiểm thử SEO Bridge chuẩn 3 khóa SHA-256',
                'summary' => 'Tóm tắt bài kiểm thử SEO Bridge.',
                'content_html' => $longHtml,
                'faqs' => [
                    ['question' => 'API có lưu bản nháp không?', 'answer' => 'Có, mặc định luôn lưu ở trạng thái bản nháp an toàn.'],
                ],
                'featured_media_id' => $mediaId,
                'og_media_id' => $mediaId,
                'meta_title' => 'Bài kiểm thử SEO Bridge chuẩn 3 khóa',
                'meta_description' => 'Mô tả meta chuẩn SEO kiểm thử luồng đẩy bài Draft-First vào Laravel Filament kèm kiểm định 3 khóa SHA-256.',
                'meta_keywords' => 'seo laravel, bac ninh',
                'is_published' => true,
                'qc_audit' => [
                    'policy_lock_sha256' => str_repeat('a', 64),
                    'article_sha256' => str_repeat('b', 64),
                    'challenger_score' => 95,
                    'challenger_hard_fails' => 0,
                ],
            ])
            ->assertCreated();

        $this->assertFalse($created->json('is_published'));

        $post = Post::query()->where('slug', $slug)->firstOrFail();
        $this->assertEquals([['q' => 'API có lưu bản nháp không?', 'a' => 'Có, mặc định luôn lưu ở trạng thái bản nháp an toàn.']], $post->faqs);
        $this->assertDatabaseHas('slugs', ['key' => $slug, 'reference_id' => $post->id, 'reference_type' => Post::class]);

        // Duplicate POST returns 409 Conflict
        $this->withToken($this->token)
            ->postJson('/api/seo-bridge/v1/posts', [
                'bn_code' => 'BN999',
                'slug' => $slug,
                'category_slug' => $catSlug,
                'title' => 'Trùng slug',
                'summary' => 'Tóm tắt.',
                'content_html' => $longHtml,
                'meta_title' => 'Trùng slug',
                'meta_description' => 'Mô tả kiểm thử chống ghi đè bài đã tồn tại trên hệ thống CMS Laravel.',
                'qc_audit' => [
                    'policy_lock_sha256' => str_repeat('a', 64),
                    'article_sha256' => str_repeat('b', 64),
                    'challenger_score' => 95,
                    'challenger_hard_fails' => 0,
                ],
            ])
            ->assertStatus(409);

        // PATCH updates content and records revision history
        $patched = $this->withToken($this->token)
            ->patchJson('/api/seo-bridge/v1/posts/'.$slug, [
                'change_reason' => 'Tối ưu Meta Title theo tín hiệu CTR thấp từ Google Search Console ngày 100',
                'meta_title' => 'Tiêu đề mới tối ưu theo GSC ngày 100',
                'qc_audit' => [
                    'policy_lock_sha256' => str_repeat('a', 64),
                    'article_sha256' => str_repeat('c', 64),
                    'challenger_score' => 96,
                    'challenger_hard_fails' => 0,
                ],
            ])
            ->assertOk();

        $this->assertSame(1, $patched->json('revisions_count'));
        $post->refresh();
        $this->assertSame('Tiêu đề mới tối ưu theo GSC ngày 100', $post->meta_title);
        $this->assertCount(1, $post->data['seo_revisions']);
        $revision = $post->data['seo_revisions'][0];
        $this->assertSame('seo laravel, bac ninh', $revision['meta_keywords'] ?? null);
        $this->assertSame($mediaId, $revision['featured_media_id'] ?? null);
        $this->assertSame($mediaId, $revision['og_media_id'] ?? null);
        $this->assertEquals([['q' => 'API có lưu bản nháp không?', 'a' => 'Có, mặc định luôn lưu ở trạng thái bản nháp an toàn.']], $revision['faqs'] ?? []);

        // The fingerprint follows edits to the post, and publishing is not an edit
        $listed = fn (): string => collect($this->withToken($this->token)->getJson('/api/seo-bridge/v1/inventory')->json('posts'))
            ->firstWhere('slug', $slug)['state_sha256'];
        $this->assertNotSame($created->json('state_sha256'), $patched->json('state_sha256'));
        $this->assertSame($patched->json('state_sha256'), $listed());
        $post->update(['is_published' => true, 'published_at' => now()]);
        $this->assertSame($patched->json('state_sha256'), $listed());
        $post->update(['content' => $longHtml.'<p>Sửa tay trên web.</p>']);
        $this->assertNotSame($patched->json('state_sha256'), $listed());

        // DELETE endpoint is never exposed
        $this->withToken($this->token)
            ->deleteJson('/api/seo-bridge/v1/posts/'.$slug)
            ->assertStatus(405);
    }
}
