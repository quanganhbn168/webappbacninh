<?php

namespace App\Domain\Content;

use App\Models\Post;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/** The last few texts an article had before SEO Factory replaced them, kept in its data column. */
final class PostRevisions
{
    public const KEEP = 3;

    private const FIELDS = [
        'title', 'summary', 'meta_title', 'meta_description', 'meta_keywords',
        'featured_media_id', 'og_media_id', 'content', 'faqs',
    ];

    /** @return array<int, array<string, mixed>> oldest first */
    public static function of(Post $post): array
    {
        return array_values($post->data['seo_revisions'] ?? []);
    }

    /**
     * The article's data with its current text added as a revision; the caller saves it.
     *
     * @return array<string, mixed>
     */
    public static function withCurrent(Post $post, string $reason): array
    {
        return self::append($post, self::of($post), $reason);
    }

    /** Brings a kept text back; the text it replaces is kept in turn. */
    public static function restore(Post $post, string $savedAt): void
    {
        DB::transaction(function () use ($post, $savedAt): void {
            $current = Post::query()->lockForUpdate()->findOrFail($post->getKey());
            $revisions = self::of($current);
            $index = array_search($savedAt, array_column($revisions, 'saved_at'), true);

            if ($index === false) {
                throw new RuntimeException('Bản cũ này không còn được lưu.');
            }

            $revision = $revisions[$index];
            unset($revisions[$index]);

            $current->fill(Arr::only($revision, self::FIELDS) + [
                'data' => self::append($current, $revisions, 'Thay bằng bản cũ trong trang quản trị'),
            ])->save();
        });
    }

    /**
     * @param  array<int, array<string, mixed>>  $revisions
     * @return array<string, mixed>
     */
    private static function append(Post $post, array $revisions, string $reason): array
    {
        // Microseconds, because the time also names the revision.
        $revisions[] = ['saved_at' => now()->format('Y-m-d\TH:i:s.uP'), 'reason' => $reason] + $post->only(self::FIELDS);

        return ['seo_revisions' => array_slice($revisions, -self::KEEP)] + ($post->data ?? []);
    }
}
