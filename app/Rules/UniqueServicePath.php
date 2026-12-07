<?php

namespace App\Rules;

use App\Models\OperationService;
use App\Models\Service;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Eloquent\Model;

/**
 * Services and operation services are both served at /dich-vu/{slug}, so a slug may be
 * used by only one of them.
 */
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

        foreach ([Service::class, OperationService::class] as $model) {
            $taken = $model::query()->where('slug', $value)
                ->when($this->ignore instanceof $model, fn ($query) => $query->whereKeyNot($this->ignore->getKey()))
                ->exists();

            if ($taken) {
                $fail('Đường dẫn này đã được một dịch vụ khác dùng.');

                return;
            }
        }
    }
}
