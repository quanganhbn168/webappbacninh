<?php

namespace App\Domain\Media\Actions;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Imagick;
use RuntimeException;

/** Photographs a running website for the catalog. Needs Node and the browser of Playwright, so it runs where the source is worked on. */
final class ShootWebsite
{
    /** What the catalog shows: the card and the first slide, then the upright phone. */
    private const SIZES = ['computer' => [1200, 750, 'may-tinh'], 'phone' => [480, 1100, 'dien-thoai']];

    /**
     * @return array{computer: string, phone: string} the files, ready to be sent to the media library
     */
    public function execute(string $address, string $name, string $folder): array
    {
        $raw = storage_path('framework/shots-'.Str::lower(Str::random(8)));
        File::ensureDirectoryExists($raw);
        File::ensureDirectoryExists($folder);

        try {
            $run = Process::path(base_path())->timeout(120)->run(['node', 'scripts/shoot-website.mjs', $address, $raw]);

            if ($run->failed()) {
                throw new RuntimeException('Không chụp được: '.(trim($run->errorOutput()) ?: 'trình duyệt dừng giữa chừng.'));
            }

            return array_map(fn (string $screen): string => $this->fit("{$raw}/{$screen}.png", $folder, Str::slug($name), self::SIZES[$screen]), array_combine(array_keys(self::SIZES), array_keys(self::SIZES)));
        } finally {
            File::deleteDirectory($raw);
        }
    }

    /** @param  array{int, int, string}  $size */
    private function fit(string $source, string $folder, string $name, array $size): string
    {
        [$width, $height, $screen] = $size;
        $picture = new Imagick($source);
        $picture->cropThumbnailImage($width, $height);
        $picture->setImagePage($width, $height, 0, 0);
        $picture->stripImage();
        $picture->setImageFormat('webp');
        $picture->setImageCompressionQuality(82);
        $picture->writeImage($file = "{$folder}/{$name}-{$screen}.webp");

        return $file;
    }
}
