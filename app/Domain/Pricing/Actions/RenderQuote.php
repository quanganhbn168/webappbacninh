<?php

namespace App\Domain\Pricing\Actions;

use App\Models\Service;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;

/** The quote of a service as a PDF, from the plans as they are now: a price changed on the site is changed here too. */
final class RenderQuote
{
    private const KEEP_DAYS = 30;

    public function execute(Service $service): string
    {
        $html = view('site.services.quote', [
            'service' => $service,
            'comparison' => $service->comparisonTable(),
            'updated' => $service->plans->pluck('updated_at')->push($service->updated_at)->max(),
        ])->render();

        // Drawing takes about a second. A file, because the database cache holds text only.
        return Cache::store('file')->remember('quote.'.hash('sha256', $html), now()->addDays(self::KEEP_DAYS), fn (): string => $this->draw($html));
    }

    private function draw(string $html): string
    {
        $fonts = storage_path('framework/cache/quote-fonts');
        File::ensureDirectoryExists($fonts);

        $pdf = new Dompdf(new Options([
            'chroot' => [resource_path('fonts'), public_path('images/brand')],
            'fontDir' => $fonts,
            'fontCache' => $fonts,
            'isRemoteEnabled' => false,
            'isPhpEnabled' => false,
            'isFontSubsettingEnabled' => true,
            'defaultFont' => 'Roboto',
        ]));
        $pdf->loadHtml($html, 'UTF-8');
        $pdf->setPaper('A4');
        $pdf->render();

        return (string) $pdf->output();
    }
}
