<?php

namespace App\Http\Controllers\Frontend;

use App\Models\OperationService;
use Illuminate\Contracts\View\View;

/** The page of one operation service; it is reached through /dich-vu/{slug}. */
class OperationServiceController extends FrontendController
{
    public function show(OperationService $service): View
    {
        $service->loadMissing(['image', 'secondaryImage']);

        return $this->page('site.operations.show', [
            'service' => $service,
            'showcase' => $service->showcase(),
            'pageTitle' => $service->meta_title ?: $service->title.' | '.site_config('name'),
            'pageDescription' => $service->meta_description ?: (string) $service->description,
            'ogImage' => $service->image_url,
            'schemaType' => 'Service',
            'schemaData' => ['serviceType' => $service->title],
            'schemaFaqs' => $service->faqItems(),
            'breadcrumbs' => [
                ['name' => 'Trang chủ', 'url' => route('home')],
                ['name' => 'Dịch vụ', 'url' => route('services.overview')],
                ['name' => $service->title, 'url' => $service->url],
            ],
        ]);
    }
}
