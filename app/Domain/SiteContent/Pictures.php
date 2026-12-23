<?php

namespace App\Domain\SiteContent;

use Awcodes\Curator\Models\Media;
use Closure;
use Illuminate\Support\Arr;

/** Picture fields hold numbers of the media library: checks them, and says what is behind each number. */
final class Pictures
{
    public static function inLibrary(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if (is_numeric($value) && self::describe([$value]) === []) {
                $fail("Trong kho không có ảnh nào mang số {$value}. Gửi ảnh lên trước, lấy media_id rồi điền vào đây.");
            }
        };
    }

    /**
     * Every number found in the picture fields among the values, once each.
     *
     * @param  array<string, mixed>  $values
     * @return array<int, int>
     */
    public static function numbers(string $type, array $values): array
    {
        $pictures = array_filter(ContentTypes::fields($type), fn (array $field): bool => $field['picture'] ?? false);
        $numbers = array_filter(Arr::flatten(array_intersect_key($values, $pictures)), is_numeric(...));

        return array_values(array_unique(array_map(intval(...), $numbers)));
    }

    /**
     * What there is to look at, in the order asked for. A number without a picture is left out.
     *
     * @param  array<int, int|string>  $numbers
     * @return array<int, array{media_id: int, url: string, alt: string|null, width: int|null, height: int|null}>
     */
    public static function describe(array $numbers): array
    {
        $found = $numbers === [] ? collect() : Media::query()->whereKey($numbers)->where('type', 'like', 'image/%')->get()->keyBy('id');

        return collect($numbers)->map(fn (int|string $number): ?Media => $found->get((int) $number))->filter()->map(fn (Media $media): array => [
            'media_id' => $media->id,
            'url' => $media->url,
            'alt' => $media->alt,
            'width' => $media->width,
            'height' => $media->height,
        ])->values()->all();
    }
}
