<?php

namespace App\Domain\Site\Actions;

use App\Domain\Site\Data\FaviconAssetsData;
use App\Settings\FaviconSettings;
use App\Settings\GeneralSettings;
use App\Settings\WebsiteSettings;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

final class ResolveFaviconAssets
{
    /** Colour of the browser bar around the page. */
    private const THEME_COLOR = '#0f172a';

    public function execute(): FaviconAssetsData
    {
        $general = app(GeneralSettings::class);
        $website = app(WebsiteSettings::class);
        $favicon = app(FaviconSettings::class);
        $version = trim($favicon->generated_version);
        $directory = $version === '' ? '' : GenerateFaviconAssets::DIRECTORY;
        $versionPath = $directory.'/'.GenerateFaviconAssets::VERSION_FILE;
        $generated = $directory !== ''
            && Storage::disk('public')->exists($versionPath)
            && hash_equals($version, trim(Storage::disk('public')->get($versionPath)))
            && Storage::disk('public')->exists($directory.'/favicon.ico')
            && Storage::disk('public')->exists($directory.'/favicon-512x512.png')
            && Storage::disk('public')->exists($directory.'/maskable-icon-512x512.png');
        $sourcePath = trim($website->site_favicon);
        $sourceUrl = site_asset_url($sourcePath, 'images/webapp.svg');

        return new FaviconAssetsData(
            generated: $generated,
            version: $generated ? $version : '',
            directory: $generated ? $directory : '',
            sourceUrl: $sourceUrl,
            sourceMime: $this->mimeFromPath($sourcePath === '' ? 'images/webapp.svg' : $sourcePath),
            applicationName: trim($general->name),
            shortName: Str::limit(trim($general->name), 30, ''),
            themeColor: self::THEME_COLOR,
            backgroundColor: GenerateFaviconAssets::BACKGROUND_COLOR,
        );
    }

    private function mimeFromPath(string $path): string
    {
        return match (strtolower(pathinfo(parse_url($path, PHP_URL_PATH) ?: $path, PATHINFO_EXTENSION))) {
            'png' => 'image/png',
            'webp' => 'image/webp',
            'jpg', 'jpeg' => 'image/jpeg',
            'ico' => 'image/x-icon',
            default => 'image/svg+xml',
        };
    }
}
