<?php

namespace App\Http\Controllers\Frontend;

use App\Domain\Pricing\Actions\RenderQuote;
use App\Http\Controllers\Controller;
use App\Models\Service;
use Illuminate\Http\Response;

/** The quote of a service, to download and pass on. */
class QuoteController extends Controller
{
    public function __invoke(string $slug, RenderQuote $quote): Response
    {
        $service = Service::query()->active()->with('plans')->where('slug', $slug)->firstOrFail();
        abort_unless($service->quote_url !== null, 404);

        return response($quote->execute($service), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="bao-gia-'.$service->slug.'.pdf"',
            // The page with the prices is the one to be found on Google.
            'X-Robots-Tag' => 'noindex',
        ]);
    }
}
