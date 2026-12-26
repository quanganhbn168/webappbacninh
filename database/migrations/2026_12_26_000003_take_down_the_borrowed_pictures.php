<?php

use App\Domain\Media\Actions\ImportLocalImage;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The first pages were filled with the same twenty stock pictures: a design showed another design's
 * photo, a service showed a stranger. Services now carry an object, designs without a screenshot a
 * cover of their own, and posts a new cover. The first HG Trip screenshot, which showed a
 * politician, gives way to a new one. A record whose picture was chosen in the admin is left alone,
 * and no file leaves the media library.
 */
return new class extends Migration
{
    // The stock pictures, by the start of their file hash or by the name they were imported under.
    private const BORROWED = '~^(?:(?:8bb3ac25|fb793006|4d43fc34|0153e9f1|e7c53714|ee709408|fee3cd5d|933458d1|102cdc6c|fe9d5eb4|6490865f|71bb8395|90f57c23)[0-9a-f]*'
        .'|(?:project-(?:corporate|ecommerce|landing|tour|school|software)|about-bacninh|seo-operation|hero-industrial|agency-partnership|service-(?:software|crm|marketing|website)|hero-services|crm|marketing)-[0-9a-f]{8})(?:-\d+)?\.\w+$~';

    private const HGTRIP = '~^(?:hgtrip-1-)?65ac7f12[0-9a-f]*(?:-\d+)?\.\w+$~';

    private const COVERS = [
        'website-doanh-nghiep-can-nhung-trang-nao' => 'cua-so',
        'seo-nen-tang-gom-nhung-gi' => 'kinh-lup',
        'bao-tri-website-dinh-ky-gom-nhung-gi' => 'khien',
        'chon-giao-dien-mau-hay-thiet-ke-rieng' => 'but-giay',
        'hosting-ten-mien-ssl-khac-nhau-the-nao' => 'may-chu',
        'dong-bo-noi-dung-website-va-facebook' => 'bong-thoai',
    ];

    public function up(): void
    {
        $borrowed = $this->mediaLike(self::BORROWED);

        foreach (['services' => ['image_id', 'secondary_image_id'], 'templates' => ['image_id']] as $table => $columns) {
            foreach ($columns as $column) {
                DB::table($table)->whereIn($column, $borrowed)->update([$column => null]);
            }
        }
        $this->dropFromGalleries('templates', $borrowed);

        foreach (self::COVERS as $slug => $cover) {
            $post = DB::table('posts')->where('slug', $slug)->whereIn('featured_media_id', $borrowed)->first(['id', 'title']);
            $media = $post ? app(ImportLocalImage::class)->execute("images/covers/{$cover}.webp", $post->title) : null;

            if ($media) {
                DB::table('posts')->where('id', $post->id)->update(['featured_media_id' => $media->id]);
            }
        }

        $old = $this->mediaLike(self::HGTRIP);

        foreach (DB::table('projects')->whereIn('image_id', $old)->get(['id', 'title', 'gallery']) as $project) {
            $media = app(ImportLocalImage::class)->execute('images/showcase/hgtrip-top.webp', $project->title);

            if ($media) {
                // The new screenshot takes the same places: on the card and in the gallery.
                $gallery = array_map(fn (mixed $item): mixed => in_array((int) $item, $old, true) ? $media->id : $item, json_decode((string) $project->gallery, true) ?: []);
                DB::table('projects')->where('id', $project->id)->update(['image_id' => $media->id, 'gallery' => json_encode($gallery)]);
            }
        }
    }

    /** @return array<int, int> */
    private function mediaLike(string $pattern): array
    {
        return DB::table('curator')->pluck('path', 'id')
            ->filter(fn (string $path): bool => preg_match($pattern, basename($path)) === 1)
            ->keys()->all();
    }

    /** @param array<int, int> $media */
    private function dropFromGalleries(string $table, array $media): void
    {
        foreach (DB::table($table)->whereNotNull('gallery')->pluck('gallery', 'id') as $id => $gallery) {
            $before = json_decode($gallery, true) ?: [];
            $after = array_values(array_filter($before, fn (mixed $item): bool => ! in_array((int) $item, $media, true)));

            if ($after !== $before) {
                DB::table($table)->where('id', $id)->update(['gallery' => json_encode($after)]);
            }
        }
    }
};
