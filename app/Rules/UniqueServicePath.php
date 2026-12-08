<?php

namespace App\Rules;

use App\Models\Service;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Eloquent\Model;

/** Each /dich-vu/{slug} address belongs to one service or one fixed page. */
class UniqueServicePath implements ValidationRule
{
    public function __construct(private readonly ?Model $ignore = null) {}

    /** Fixed pages that already own a /dich-vu/{slug} address. */
    private const RESERVED = ['hosting-domain-email'];

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (in_array($value, self::RESERVED, true)) {
            $fail('Đường dẫn này đã dành cho một trang cố định.');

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
