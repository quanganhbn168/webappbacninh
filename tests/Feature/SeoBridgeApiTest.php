<?php

namespace Tests\Feature;

use App\Domain\Content\PostFingerprint;
use App\Domain\Content\PostRevisions;
use App\Filament\Resources\Posts\Pages\EditPost;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\User;
use Awcodes\Curator\Models\Media;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Livewire\Livewire;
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
                'expected_state_sha256' => $created->json('state_sha256'),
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

    public function test_saving_untouched_in_the_admin_is_not_an_edit_but_changing_what_readers_see_is(): void
    {
        $post = $this->samplePost();
        $before = PostFingerprint::of($post);

        Livewire::actingAs($this->admin(), 'admin')->test(EditPost::class, ['record' => $post->id])
            ->call('save')->assertHasNoFormErrors();

        $saved = $post->fresh();
        $this->assertNotSame($post->content, $saved->content, 'The editor is expected to rewrite the markup');
        $this->assertSame($before, PostFingerprint::of($saved));

        foreach ([
            ['content' => str_replace('5 triệu', '6 triệu', $saved->content)],
            ['content' => str_replace('/bang-gia', '/lien-he', $saved->content)],
            ['content' => str_replace('a.webp', 'b.webp', $saved->content)],
            ['content' => str_replace(['<h2>', '</h2>'], ['<h3>', '</h3>'], $saved->content)],
            ['faqs' => [['q' => 'Hỏi?', 'a' => '<p>Đáp khác.</p>']]],
            ['meta_title' => 'Meta khác'],
            ['featured_media_id' => Media::query()->firstOrFail()->id],
        ] as $edit) {
            $this->assertNotSame($before, PostFingerprint::of($saved->replicate()->fill($edit)), (string) json_encode($edit));
        }
    }

    public function test_an_update_never_overwrites_a_text_the_caller_has_not_seen(): void
    {
        $post = $this->samplePost();
        $seen = PostFingerprint::of($post);
        $post->update(['content' => '<p>Anh sửa tay trên web.</p>']);

        $this->patchContent($post, null)->assertJsonValidationErrors('expected_state_sha256');
        $this->patchContent($post, $seen)->assertStatus(409)->assertJsonPath('state_sha256', PostFingerprint::of($post->fresh()));

        $this->assertSame('<p>Anh sửa tay trên web.</p>', $post->fresh()->content);
        $this->assertSame([], PostRevisions::of($post->fresh()));
    }

    public function test_keeps_the_last_three_texts_and_the_admin_can_bring_one_back(): void
    {
        $post = $this->samplePost();
        $post->update(['data' => ['bn_code' => 'BN1']]);
        for ($round = 1; $round <= 5; $round++) {
            $this->patchContent($post, PostFingerprint::of($post->fresh()), "Bản số {$round}. ")->assertOk();
        }

        $kept = PostRevisions::of($post->fresh());
        $this->assertCount(3, $kept);
        $this->assertStringContainsString('Bản số 2', $kept[0]['content']);
        $this->assertStringContainsString('Bản số 4', $kept[2]['content']);

        Livewire::actingAs($this->admin(), 'admin')->test(EditPost::class, ['record' => $post->id])
            ->callAction('restoreRevision', ['revision' => $kept[1]['saved_at']])
            ->assertHasNoActionErrors()->assertNotified('Đã khôi phục bản cũ');

        $restored = $post->fresh();
        $this->assertStringContainsString('Bản số 3', $restored->content);
        $this->assertSame('BN1', $restored->data['bn_code']);
        $this->assertCount(3, PostRevisions::of($restored));
        $this->assertStringContainsString('Bản số 5', PostRevisions::of($restored)[2]['content']);
    }

    public function test_the_restore_button_is_hidden_without_older_texts(): void
    {
        Livewire::actingAs($this->admin(), 'admin')->test(EditPost::class, ['record' => $this->samplePost()->id])
            ->assertActionHidden('restoreRevision');
    }

    private function samplePost(): Post
    {
        return Post::create([
            'title' => 'Bài mẫu', 'slug' => 'bai-mau-'.Str::lower(Str::random(8)), 'summary' => 'Tóm tắt', 'meta_title' => 'Meta',
            'content' => "<h2>Mục một &amp; hai</h2>\n<p>Giá <strong>5 triệu</strong>, xem <a href=\"https://webappbacninh.vn/bang-gia\" title=\"Giá\">bảng giá</a>.</p>\n"
                ."<figure><img src=\"https://webappbacninh.vn/storage/a.webp\" alt=\"Ảnh bìa có mô tả\" /><figcaption>Chú thích.</figcaption></figure>\n"
                ."<ul>\n<li>Một</li>\n</ul>\n<table>\n<thead>\n<tr>\n<th align=\"right\">Giá</th>\n</tr>\n</thead>\n<tbody>\n<tr>\n<td>5</td>\n</tr>\n</tbody>\n</table>\n<hr />",
            'faqs' => [['q' => 'Hỏi?', 'a' => "<p>Đáp.</p>\n<ul>\n<li>Một</li>\n</ul>"]],
        ])->fresh();
    }

    private function patchContent(Post $post, ?string $expected, string $text = 'Nội dung mới. '): TestResponse
    {
        return $this->withToken($this->token)->patchJson('/api/seo-bridge/v1/posts/'.$post->slug, array_filter([
            'expected_state_sha256' => $expected,
            'change_reason' => 'Đẩy lại từ SEO Factory',
            'content_html' => '<p>'.str_repeat($text, 20).'</p>',
            'qc_audit' => [
                'policy_lock_sha256' => str_repeat('a', 64),
                'article_sha256' => str_repeat('b', 64),
                'challenger_score' => 95,
                'challenger_hard_fails' => 0,
            ],
        ]));
    }

    private function admin(): User
    {
        return User::whereHas('roles', fn ($query) => $query->where('name', 'super_admin'))->firstOrFail();
    }
}
