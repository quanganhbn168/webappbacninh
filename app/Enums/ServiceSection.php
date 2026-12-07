<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Which group of the services page a landing service is listed in. It does not change
 * the address: every service is /dich-vu/{slug}.
 */
enum ServiceSection: string implements HasLabel
{
    case Website = 'website';
    case General = 'general';

    public function getLabel(): string
    {
        return match ($this) {
            self::Website => 'Thiết kế website',
            self::General => 'Dịch vụ khác (phần mềm, CRM, SEO…)',
        };
    }
}
