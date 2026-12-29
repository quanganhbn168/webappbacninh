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

    /** Both pages talk to salespeople of property and cars, so they show the designs of those industries only. */
    private const INDUSTRIES = ['bat-dong-san', 'o-to'];

    /** The two pages that sell landing pages. Created once; a page edited in the admin is never overwritten. */
    public function run(): void
    {
        $designs = array_filter(TemplateSeeder::RUNNING_LANDINGS, fn (array $design): bool => in_array($design['industry'][0], self::INDUSTRIES, true));
        $themes = Template::query()->whereIn('slug', array_column($designs, 'slug'))->ordered()->pluck('id')->all();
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
