<?php

namespace App\Rules;

use App\Models\Service;
use App\Models\ServiceGroup;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Eloquent\Model;

/** Each /dich-vu/{slug} address belongs to one service or one category. */
class UniqueServicePath implements ValidationRule
{
    public function __construct(private readonly ?Model $ignore = null) {}

    /** Addresses of former pages that lead elsewhere (App\Domain\Site\OldAddresses). */
    private const RESERVED = ['hosting-domain-email'];

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (in_array($value, self::RESERVED, true)) {
            $fail('Đường dẫn này là địa chỉ cũ, đang dẫn sang trang Hosting.');

            return;
        }

        if (ServiceGroup::query()->where('slug', $value)->exists()) {
            $fail('Đường dẫn này là trang của một danh mục dịch vụ.');

            return;
        }

        $taken = Service::query()->where('slug', $value)
            ->when($this->ignore, fn($query) => $query->whereKeyNot($this->ignore->getKey()))
            ->exists();

        if ($taken) {
            $fail('Đường dẫn này đã được một dịch vụ khác dùng.');
        }
    }
}
