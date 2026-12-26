<?php

namespace App\Traits;

use App\Support\FrontendMenuCache;

/** Menus read the name, address and visibility of this model, so a change to it rebuilds them. */
trait ShownInMenus
{
    protected static function bootShownInMenus(): void
    {
        static::saved(fn () => app(FrontendMenuCache::class)->forgetAll());
        static::deleted(fn () => app(FrontendMenuCache::class)->forgetAll());
    }
}
