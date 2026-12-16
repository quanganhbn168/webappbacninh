<?php

namespace Tests\Feature;

use App\Filament\Resources\Posts\Pages\CreatePost;
use App\Filament\Resources\Posts\Pages\EditPost;
use App\Models\Post;
use App\Models\User;
use Awcodes\Curator\Models\Media;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

/** Dates, byline and the output every article gets without extra work. */
class ArticlePublishingTest extends TestCase
{
    use DatabaseTransactions;

    public function test_the_updated_date_moves_only_when_the_text_changes(): void
    {
        $post = $this->article('<p>Nội dung.</p><ul><li>Một ý</li></ul>');
        $post->update(['published_at' => now()->subDays(10)]);
        $post->update(['is_featured' => true, 'content' => str_replace('<ul>', "\n<ul>", $post->content)]);
        $this->assertTrue($post->fresh()->modified_at->equalTo($post->fresh()->published_at));
        $this->get($post->url)->assertOk()->assertSee('Đăng ngày')->assertDontSee('Cập nhật <time', false);

        $post->update(['content' => $post->content.'<p>Bổ sung một đoạn mới.</p>']);
        $post = $post->fresh();

        $this->assertTrue($post->modified_at->isToday());
        $this->get($post->url)->assertOk()
            ->assertSee('Cập nhật <time datetime="'.now()->toDateString().'"', false)
            ->assertSee('"dateModified":"'.$post->modified_at->toIso8601String().'"', false);
    }

    public function test_the_author_is_whoever_created_the_article(): void
    {
        $unsigned = $this->article('<p>Nội dung.</p>');
        $this->get($unsigned->url)->assertSee('Tác giả: '.site_config('name'))->assertSee('"author":{"@id":', false);

        $writer = User::whereHas('roles', fn ($query) => $query->where('name', 'super_admin'))->firstOrFail();
        $title = 'Bài của người viết '.Str::random(8);
        Livewire::actingAs($writer, 'admin')->test(CreatePost::class)
            ->fillForm(['title' => $title, 'slug' => '', 'content' => '<p>Nội dung.</p>', 'is_published' => true])
            ->call('create')->assertHasNoFormErrors();
        $post = Post::where('title', $title)->firstOrFail();

        $this->assertSame($writer->id, $post->user_id);
        $this->assertNotNull($post->published_at);
        $this->get($post->url)->assertSee('Tác giả: '.$writer->name)
            ->assertSee('"author":{"@type":"Person","name":"'.$writer->name.'"}', false);

        // Someone else editing it later does not take the byline.
        $editor = User::factory()->create();
        $editor->assignRole($writer->roles->first());
        Livewire::actingAs($editor, 'admin')->test(EditPost::class, ['record' => $post->id])
            ->fillForm(['title' => $title.' sửa'])->call('save')->assertHasNoFormErrors();
        $this->assertSame($writer->id, $post->fresh()->user_id);
    }

    public function test_the_publication_date_is_set_when_the_article_goes_out(): void
    {
        $post = Post::create(['title' => 'Nháp '.Str::random(8), 'content' => '<p>Nội dung.</p>', 'is_published' => false]);
        $this->assertNull($post->fresh()->published_at, 'Saving a draft does not set a publication date.');

        $this->travel(3)->days();
        $post->fresh()->update(['is_published' => true]);
        $post = $post->fresh();

        $this->assertTrue($post->published_at->isToday());
        $this->assertFalse($post->published_at->isSameDay($post->created_at));
        $this->assertNull($post->content_updated_at);
    }

    public function test_output_is_standard_without_extra_work_from_the_writer(): void
    {
        $media = Media::query()->whereNotNull('width')->firstOrFail();
        $post = $this->article('<h1>Tiêu đề dán vào</h1><p>Đoạn đầu của bài dùng làm mô tả khi người viết bỏ trống.</p><p><img src="'.$media->url.'" alt="Ảnh"></p>');
        $html = $this->get($post->url)->assertOk()->getContent();

        $this->assertSame(1, substr_count($html, '<h1'));
        $this->assertStringContainsString('<meta name="description" content="Tiêu đề dán vào Đoạn đầu của bài', $html);
        $this->assertStringContainsString('width="'.$media->width.'" height="'.$media->height.'"', $html);
        // No picture of its own in the share tags: the website's, never the SVG placeholder.
        $this->assertStringNotContainsString('placeholder.svg', $html);
    }

    private function article(string $content): Post
    {
        return Post::create(['title' => 'Bài '.Str::random(10), 'content' => $content, 'is_published' => true, 'published_at' => now()->subMinute()]);
    }
}
