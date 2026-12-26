<?php

namespace Database\Seeders;

use App\Domain\Landing\OfferDefaults;
use App\Enums\LandingTemplate;
use App\Models\LandingPage;
use App\Models\Template;
use Illuminate\Database\Seeder;

class LandingPageSeeder extends Seeder
{
    public const SALE = 'cho-sale';

    public const TEAM = 'cho-nhom-sale';

    /** The two pages that sell landing pages. Created once; a page edited in the admin is never overwritten. */
    public function run(): void
    {
        $themes = Template::query()->whereIn('slug', array_column(TemplateSeeder::RUNNING_LANDINGS, 'slug'))->ordered()->pluck('id')->all();
        $pages = [
            self::SALE => [OfferDefaults::sample(), OfferDefaults::content()],
            self::TEAM => [OfferDefaults::teamSample(), OfferDefaults::teamContent()],
        ];

        foreach ($pages as $slug => [$sample, $content]) {
            LandingPage::query()->firstOrCreate(['slug' => $slug], $sample + [
                'template' => LandingTemplate::Offer,
                'is_active' => true,
                'noindex' => false,
                'content' => ['theme_ids' => $themes] + $content,
            ]);
        }
    }
}
