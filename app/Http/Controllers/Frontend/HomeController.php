<?php

namespace App\Http\Controllers\Frontend;

use App\Models\Post;
use App\Models\PricingPlan;
use App\Models\Project;
use App\Models\Service;
use App\Models\Template;
use App\Models\Testimonial;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;

class HomeController extends FrontendController
{
    /** Tabs of the theme block: title => slugs of the theme industries it gathers. */
    private const THEME_TABS = [
        'Sản xuất – Công nghiệp' => ['san-xuat', 'may-moc-thiet-bi'],
        'Xây dựng – Nội thất' => ['noi-that'],
        'Thương mại – Dịch vụ' => ['thuong-mai', 'dich-vu', 'dien-gia-dung'],
    ];

    public function __invoke(): View
    {
        $themes = Template::query()->forCatalog()->get();

        return $this->sitePage('home', 'site.home', [
            'b2bService' => Service::query()->where('slug', 'website-doanh-nghiep')->firstOrFail(),
            'waasService' => Service::query()->where('slug', 'thue-website-tron-goi')->firstOrFail(),
            'projects' => Project::query()->forCatalog()->take(3)->get(),
            'themeTabs' => collect(self::THEME_TABS)
                ->map(fn (array $slugs): Collection => $themes->filter(fn (Template $theme): bool => in_array($theme->category?->slug, $slugs, true))->take(4)->values())
                ->filter(fn (Collection $tabThemes): bool => $tabThemes->isNotEmpty()),
            'carePlans' => PricingPlan::query()->inGroup('care')->get(),
            'websitePlans' => PricingPlan::query()->inGroup('website')->get(),
            'testimonials' => Testimonial::query()->active()->take(3)->get(),
            'posts' => Post::query()->forCatalog()->take(4)->get(),
            'schemaType' => 'WebPage',
        ]);
    }
}
