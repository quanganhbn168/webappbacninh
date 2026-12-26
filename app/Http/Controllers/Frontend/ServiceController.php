<?php

namespace App\Http\Controllers\Frontend;

use App\Models\Project;
use App\Models\Service;
use App\Models\ServiceGroup;
use App\Models\Template;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

/** Services → category → service. A category and a service share /dich-vu/{slug}, never the same slug. */
class ServiceController extends FrontendController
{
    /** Designs of the industry shown on the page of a service made for it. */
    private const DESIGNS = 6;

    public function show(string $slug): View|RedirectResponse
    {
        $service = Service::query()->active()->with(['plans', 'group.services', 'industry', 'image', 'secondaryImage'])->where('slug', $slug)->first();

        return $service ? $this->detail($service) : $this->category($slug);
    }

    private function category(string $slug): View|RedirectResponse
    {
        $category = ServiceGroup::query()->active()->where('slug', $slug)
            ->with(['services' => fn ($services) => $services->active()->ordered()->with('plans')])->firstOrFail();
        abort_if($category->services->isEmpty(), 404);

        if ($category->services->count() === 1) {
            return redirect($category->url, 302);
        }

        return $this->page('site.services.category', [
            'category' => $category,
            'projects' => Project::query()->forCatalog()->whereHas('services', fn ($services) => $services->where('service_group_id', $category->id))->take(3)->get(),
            'others' => ServiceGroup::query()->active()->whereKeyNot($category->id)->with(['services' => fn ($services) => $services->active()->ordered()])
                ->get()->filter(fn (ServiceGroup $other): bool => $other->services->isNotEmpty()),
            // "… tại Bắc Ninh" is how the services in it are titled: two pages must not compete for one search.
            'pageTitle' => $category->name.': dịch vụ và bảng giá',
            'pageDescription' => trim($category->description.' Gồm: '.$category->services->pluck('name')->implode(', ').'.'),
            'schemaType' => 'CollectionPage',
            'schemaItems' => $category->services->map(fn (Service $service): array => ['name' => $service->name, 'url' => $service->url])->all(),
            'breadcrumbs' => [
                ['name' => 'Trang chủ', 'url' => route('home')],
                ['name' => 'Dịch vụ', 'url' => route('services.overview')],
                ['name' => $category->name, 'url' => $category->url],
            ],
        ]);
    }

    private function detail(Service $service): View|RedirectResponse
    {
        // Not for good: the landing page that sells this service may be switched off again.
        if ($service->landingPage) {
            return redirect($service->url, 302);
        }

        $category = $service->group?->is_active && $service->group->url !== $service->url ? $service->group : null;

        return $this->page($service->is_landing ? 'site.services.detail' : 'site.services.dynamic', [
            'service' => $service,
            'showcase' => $service->showcase(),
            'related' => $service->related(),
            'designs' => $service->industry
                ? Template::query()->forCatalog()->where('template_category_id', $service->industry->id)->take(self::DESIGNS)->get()
                : collect(),
            'pageTitle' => $service->meta_title ?: $service->title.' | '.site_config('name'),
            'pageDescription' => $service->meta_description ?: (string) $service->description,
            'ogImage' => $service->image_url,
            ...($service->noindex ? ['robots' => 'noindex, follow'] : []),
            'schemaType' => 'Service',
            'schemaData' => ['serviceType' => $service->title],
            'schemaFaqs' => $service->is_landing ? $service->faqItems() : [],
            'breadcrumbs' => array_values(array_filter([
                ['name' => 'Trang chủ', 'url' => route('home')],
                ['name' => 'Dịch vụ', 'url' => route('services.overview')],
                $category ? ['name' => $category->name, 'url' => $category->url] : null,
                ['name' => $service->name, 'url' => $service->url],
            ])),
        ]);
    }
}
