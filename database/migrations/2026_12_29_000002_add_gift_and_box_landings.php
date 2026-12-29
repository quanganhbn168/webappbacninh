<?php

use App\Domain\Media\Actions\ImportLocalImage;
use App\Models\Template;
use Database\Seeders\TemplateSeeder;
use Illuminate\Database\Migrations\Migration;

/** The gift basket, corporate gift and rigid box landing pages join the catalog. Designs already there are left alone. */
return new class extends Migration
{
    private const SLUGS = ['landing-gio-qua-tet', 'landing-qua-tet-doanh-nghiep', 'landing-xuong-hop-cung'];

    public function up(): void
    {
        (new TemplateSeeder)->addRunningLandings(app(ImportLocalImage::class));
    }

    public function down(): void
    {
        Template::query()->whereIn('slug', self::SLUGS)->get()->each->delete();
    }
};
