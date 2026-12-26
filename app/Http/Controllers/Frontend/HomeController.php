<?php

namespace App\Http\Controllers\Frontend;

use App\Domain\Site\Showcase;
use App\Models\Post;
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

    /** Tabs of the price block: title => the services whose plans it shows. */
    private const PRICE_TABS = [
        'Bảo trì website' => ['hosting-bao-tri-website'],
        'Thiết kế và thuê website' => ['website-doanh-nghiep', 'thue-website-tron-goi'],
        'Landing page' => ['landing-page'],
    ];

    private const PROJECTS = 3;

    public function __invoke(): View
    {
        // Within a tab, themes that can be opened and tried come first.
        $themes = Template::query()->forCatalog()->get()->sortByDesc(fn (Template $theme): bool => filled($theme->preview_url));

        return $this->sitePage('home', 'site.home', [
            'bodyClass' => 'page-home',
            'b2bService' => Service::query()->where('slug', 'website-doanh-nghiep')->firstOrFail(),
            'waasService' => Service::query()->where('slug', 'thue-website-tron-goi')->firstOrFail(),
            'projects' => $this->projects(),
            'themeTabs' => collect(self::THEME_TABS)
                ->map(fn (array $slugs): Collection => $themes->filter(fn (Template $theme): bool => in_array($theme->category?->slug, $slugs, true))->take(4)->values())
                ->filter(fn (Collection $tabThemes): bool => $tabThemes->isNotEmpty()),
            'priceTabs' => collect(self::PRICE_TABS)->map(Service::plansOf(...))->filter->isNotEmpty(),
            'testimonials' => Testimonial::query()->active()->take(3)->get(),
            'posts' => Post::query()->forCatalog()->take(4)->get(),
            'schemaType' => 'WebPage',
        ]);
    }

    /**
     * Projects in the order set in the admin, leaving out the websites already running at the top
     * of the page as long as enough others remain.
     *
     * @return Collection<int, Project>
     */
    private function projects(): Collection
    {
        $projects = Project::query()->forCatalog()->get();
        $shown = array_column(Showcase::SITES, 'address');
        $others = $projects->reject(fn (Project $project): bool => in_array(
            preg_replace('/^www\./', '',(string) parse_url((string) $project->link, PHP_URL_HOST)), $shown, true,
        ));

        return ($others->count() >= self::PROJECTS ? $others : $projects)->take(self::PROJECTS)->values();
    }
}
