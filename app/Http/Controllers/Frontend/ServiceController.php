<?php

namespace App\Http\Controllers\Frontend;

use App\Models\OperationService;
use App\Models\Service;
use Illuminate\Contracts\View\View;

class ServiceController extends FrontendController
{
    /**
     * /dich-vu/{slug}: a design service, any other service or an operation service.
     * Their slugs share this one namespace (the admin forms keep them apart).
     */
    public function show(string $slug): View
    {
        $service = Service::query()->active()->where('slug', $slug)->first();
        if ($service) {
            return $service->is_landing ? $this->landingPage($service) : $this->dynamicDetail($service);
        }

        $operation = OperationService::query()->active()->where('slug', $slug)->firstOrFail();

        return app(OperationServiceController::class)->show($operation);
    }

    private function landingPage(Service $landing): View
    {
        $landing->loadMissing(['image', 'secondaryImage']);

        return $this->page('site.services.show', [
            'service' => $landing,
            'showcase' => $landing->showcase(),
            'pageTitle' => $landing->meta_title ?: $landing->title.' | '.site_config('name'),
            'pageDescription' => $landing->meta_description ?: (string) $landing->description,
            'ogImage' => $landing->image_url,
            'schemaType' => 'Service',
            'schemaData' => ['serviceType' => $landing->title],
            'schemaFaqs' => $landing->faqItems(),
            'breadcrumbs' => [
                ['name' => 'Trang chủ', 'url' => route('home')],
                ['name' => 'Dịch vụ', 'url' => route('services.overview')],
                ['name' => $landing->title, 'url' => $landing->url],
            ],
        ]);
    }

    private function dynamicDetail(Service $service): View
    {
        return $this->page('site.services.dynamic', [
            'service' => $service,
            'showcase' => $service->showcase(),
            'pageTitle' => $service->meta_title ?: $service->title.' | '.site_config('name'),
            'pageDescription' => $service->meta_description ?: ($service->description ?: ''),
            'canonicalUrl' => $service->url,
            'ogImage' => $service->image_url,
            'schemaType' => 'Service',
            'schemaData' => ['serviceType' => $service->title],
            'breadcrumbs' => [
                ['name' => 'Trang chủ', 'url' => route('home')],
                ['name' => 'Dịch vụ', 'url' => route('services.overview')],
                ['name' => $service->title, 'url' => $service->url],
            ],
        ]);
    }
}
