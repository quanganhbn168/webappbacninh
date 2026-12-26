<?php

namespace App\Http\Controllers\Frontend;

use App\Enums\LandingTemplate;
use App\Models\LandingPage;
use App\Models\Template;
use Illuminate\Contracts\View\View;

class LandingPageController extends FrontendController
{
    public function show(string $slug): View
    {
        $landing = LandingPage::query()->active()->where('slug', $slug)->firstOrFail();

        return $landing->template === LandingTemplate::Offer
            ? $this->offer($landing)
            : view($landing->template->view(), ['landing' => $landing, 'c' => $landing->data()]);
    }

    /** A page that sells our own work, inside the header and footer of the site. */
    private function offer(LandingPage $landing): View
    {
        $content = $landing->data();
        $chosen = array_map(intval(...), $content['theme_ids']);
        $themes = Template::query()->active()->with('image')->whereKey($chosen)->get()
            ->filter(fn (Template $theme): bool => $theme->demo_source !== null)
            ->sortBy(fn (Template $theme): int|false => array_search($theme->id, $chosen, true))->values();

        return $this->page($landing->template->view(), [
            'landing' => $landing,
            'c' => $content,
            'plans' => $landing->service?->plans ?? collect(),
            'themes' => $themes,
            'pageTitle' => $landing->meta_title ?: $landing->name,
            'pageDescription' => (string) $landing->meta_description,
            ...($themes->first()?->image ? ['ogImage' => $themes->first()->image->url] : []),
            ...($landing->noindex ? ['robots' => 'noindex, nofollow'] : []),
            'schemaType' => 'Service',
            'schemaFaqs' => array_map(fn (array $faq): array => ['q' => $faq['question'], 'a' => $faq['answer']], array_values($content['faqs'])),
            'breadcrumbs' => [
                ['name' => 'Trang chủ', 'url' => route('home')],
                ['name' => 'Dịch vụ', 'url' => route('services.overview')],
                ['name' => $landing->name, 'url' => $landing->url()],
            ],
        ]);
    }
}
