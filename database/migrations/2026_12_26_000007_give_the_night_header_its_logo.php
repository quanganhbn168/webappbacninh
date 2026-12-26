<?php

use App\Domain\Media\Actions\ImportLocalImage;
use App\Settings\WebsiteSettings;
use Illuminate\Database\Migrations\Migration;

/**
 * The header and footer stand on night, where the brown logo cannot be read: the same logo in white
 * and gold goes into "Logo trắng / nền tối", unless the admin has already put one there.
 * A new install has no logo yet at this point and gets both from its seeder.
 */
return new class extends Migration
{
    public function up(): void
    {
        $website = app(WebsiteSettings::class)->refresh();
        if ($website->logo_wide_media_id === null || $website->logo_white_media_id !== null) {
            return;
        }

        $website->logo_white_media_id = app(ImportLocalImage::class)->execute('images/brand/logo-nen-toi.png', 'Logo '.site_config('name'))?->id;
        $website->save();
        app()->forgetInstance('site.settings');
    }

    /** The picture stays in the library; the site falls back to the usual logo turned white. */
    public function down(): void
    {
        $website = app(WebsiteSettings::class)->refresh();
        $website->logo_white_media_id = null;
        $website->save();
    }
};
