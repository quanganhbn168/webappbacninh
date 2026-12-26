<?php

namespace App\Enums;

use App\Domain\Landing\FreshairDefaults;
use App\Domain\Landing\OfferDefaults;
use App\Domain\Landing\PurehomeDefaults;

/** The fixed landing page layouts. Adding one means a new view, a defaults class and an admin field set. */
enum LandingTemplate: string
{
    case Purehome = 'purehome';
    case Freshair = 'freshair';
    case Offer = 'offer';

    /** The layouts that sell a customer's product; only these can be a demo in the catalog. */
    public function isProduct(): bool
    {
        return $this !== self::Offer;
    }

    public function label(): string
    {
        return match ($this) {
            self::Offer => 'Mẫu 3 — Bán dịch vụ của mình (đầu trang, chân trang của web chính, giá lấy từ Bảng giá)',
            self::Purehome => 'Mẫu 1 — PureHome (nhẹ, xanh dương, đặt hàng qua điện thoại)',
            self::Freshair => 'Mẫu 2 — FreshAir (bán hàng, thư viện ảnh, voucher, giỏ hàng)',
        };
    }

    public function view(): string
    {
        return 'landing.'.$this->value.'.index';
    }

    /** @return array<string, mixed> */
    public function defaults(): array
    {
        return match ($this) {
            self::Purehome => PurehomeDefaults::content(),
            self::Freshair => FreshairDefaults::content(),
            self::Offer => OfferDefaults::content(),
        };
    }

    /** @return array{name: string, meta_title: string, meta_description: string, price: int, compare_price: int|null} */
    public function sample(): array
    {
        return match ($this) {
            self::Purehome => PurehomeDefaults::sample(),
            self::Freshair => FreshairDefaults::sample(),
            self::Offer => OfferDefaults::sample(),
        };
    }

    /** @return array<string, string> The layouts a catalog design can use as its demo. */
    public static function demoOptions(): array
    {
        return collect(self::cases())->filter(fn (self $case): bool => $case->isProduct())
            ->mapWithKeys(fn (self $case): array => [$case->value => $case->label()])->all();
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $case): array => [$case->value => $case->label()])->all();
    }
}
