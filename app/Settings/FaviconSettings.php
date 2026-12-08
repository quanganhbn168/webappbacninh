<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

class FaviconSettings extends Settings
{
    public string $generated_version;

    public static function group(): string
    {
        return 'favicon';
    }
}
