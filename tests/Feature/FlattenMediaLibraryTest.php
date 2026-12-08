<?php

namespace Tests\Feature;

use App\Domain\Media\Actions\FlattenMediaLibrary;
use App\Models\Post;
use Awcodes\Curator\Models\Media;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FlattenMediaLibraryTest extends TestCase
{
    use DatabaseTransactions;

    public function test_library_files_move_to_the_root_and_content_follows(): void
    {
        Storage::fake('public');
        $disk = Storage::disk('public');
        // A file already at the root keeps its name, so the moved one is numbered.
        $disk->put('anh.jpg', 'root');
        $disk->put('services/anh.jpg', 'services');
        $disk->put('services/anh/thumb.jpg', 'crop');
        $disk->put('projects/chung.jpg', 'moved');
        $disk->put('projects/ngoai-thu-vien.txt', 'not in the library');
        $this->media('projects', 'chung');

        $moved = $this->media('services', 'anh', [['curation' => ['key' => 'thumb', 'path' => 'services/anh/thumb.jpg']]]);
        $missing = $this->media('kien-thuc', 'mat-file');
        $post = Post::query()->create([
            'title' => 'Bài có ảnh', 'slug' => 'bai-co-anh-'.uniqid(),
            'content' => '<p><img src="https://example.test/storage/services/anh.jpg"></p>',
            'data' => ['og' => '/storage/services/anh.jpg'],
        ]);

        app(FlattenMediaLibrary::class)->execute();

        $moved->refresh();
        $this->assertNull($moved->directory);
        $this->assertSame(['anh-2.jpg', 'anh-2'], [$moved->path, $moved->name]);
        $this->assertSame('services', $disk->get('anh-2.jpg'));
        $this->assertSame('root', $disk->get('anh.jpg'));
        $this->assertSame('crop', $disk->get('anh-2/thumb.jpg'));
        $this->assertSame('anh-2/thumb.jpg', $moved->curations[0]['curation']['path']);
        $disk->assertMissing(['services/anh.jpg', 'services/anh/thumb.jpg']);
        // The emptied folder goes; one that still holds other files stays.
        $this->assertSame(['anh-2', 'projects'], collect($disk->directories())->sort()->values()->all());
        $disk->assertExists('projects/ngoai-thu-vien.txt');

        $this->assertSame('<p><img src="https://example.test/storage/anh-2.jpg"></p>', DB::table('posts')->where('id', $post->id)->value('content'));
        $this->assertSame('/storage/anh-2.jpg', $post->refresh()->data['og']);

        $this->assertNull($missing->refresh()->directory);
        $this->assertSame('kien-thuc/mat-file.jpg', $missing->path);
        $this->assertSame(0, Media::query()->whereNotNull('directory')->count());
    }

    private function media(string $directory, string $name, ?array $curations = null): Media
    {
        return Media::create([
            'disk' => 'public', 'directory' => $directory, 'visibility' => 'public', 'name' => $name, 'path' => "{$directory}/{$name}.jpg",
            'ext' => 'jpg', 'type' => 'image/jpeg', 'width' => 10, 'height' => 10, 'size' => 10, 'curations' => $curations,
        ]);
    }
}
