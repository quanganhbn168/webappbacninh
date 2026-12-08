<?php

namespace Tests\Feature;

use App\Domain\Settings\Actions\LoadSiteSettings;
use App\Domain\Settings\Actions\SaveSiteSettings;
use App\Domain\Site\Actions\GenerateFaviconAssets;
use App\Domain\Site\Exceptions\InvalidFaviconSource;
use App\Settings\FaviconSettings;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FaviconManagementTest extends TestCase
{
    use DatabaseTransactions;

    public function test_generator_creates_real_browser_apple_pwa_maskable_and_ico_assets(): void
    {
        Storage::fake('public');
        $sourcePath = $this->putRasterSource();

        $generated = app(GenerateFaviconAssets::class)->execute($sourcePath);
        $disk = Storage::disk('public');

        $this->assertSame(GenerateFaviconAssets::DIRECTORY, $generated->directory);
        $this->assertSame($generated->version, trim($disk->get($generated->directory.'/'.GenerateFaviconAssets::VERSION_FILE)));

        $expectedSizes = [
            'favicon-16x16.png' => 16,
            'favicon-32x32.png' => 32,
            'favicon-48x48.png' => 48,
            'favicon-96x96.png' => 96,
            'favicon-144x144.png' => 144,
            'favicon-192x192.png' => 192,
            'favicon-512x512.png' => 512,
            'apple-touch-icon-120x120.png' => 120,
            'apple-touch-icon-152x152.png' => 152,
            'apple-touch-icon-167x167.png' => 167,
            'apple-touch-icon-180x180.png' => 180,
            'maskable-icon-192x192.png' => 192,
            'maskable-icon-512x512.png' => 512,
        ];

        foreach ($expectedSizes as $filename => $size) {
            $path = $generated->directory.'/'.$filename;
            $disk->assertExists($path);
            $dimensions = getimagesizefromstring($disk->get($path));
            $this->assertIsArray($dimensions, $filename.' must be a readable image');
            $this->assertSame($size, $dimensions[0], $filename.' width');
            $this->assertSame($size, $dimensions[1], $filename.' height');
            $this->assertSame('image/png', $dimensions['mime'], $filename.' mime');
        }

        $ico = $disk->get($generated->directory.'/favicon.ico');
        $this->assertSame("\x00\x00\x01\x00", substr($ico, 0, 4));
        $this->assertSame(3, unpack('vcount', substr($ico, 4, 2))['count']);

        $maskable = imagecreatefromstring($disk->get($generated->directory.'/maskable-icon-512x512.png'));
        $corner = imagecolorsforindex($maskable, imagecolorat($maskable, 0, 0));
        $this->assertSame(['red' => 255, 'green' => 255, 'blue' => 255, 'alpha' => 0], $corner);
        imagedestroy($maskable);
    }

    public function test_generator_deletes_the_previous_set_and_overwrites_one_fixed_directory(): void
    {
        Storage::fake('public');
        $sourcePath = $this->putRasterSource();
        $disk = Storage::disk('public');

        $first = app(GenerateFaviconAssets::class)->execute($sourcePath);
        $disk->put($first->directory.'/obsolete.txt', 'old');
        $disk->put($first->directory.'/'.$first->version.'/legacy-version.txt', 'old');

        $upload = UploadedFile::fake()->image('other.png', 600, 600);
        $disk->put($sourcePath, file_get_contents($upload->getRealPath()));
        $second = app(GenerateFaviconAssets::class)->execute($sourcePath);

        $this->assertSame($first->directory, $second->directory);
        $this->assertNotSame($first->version, $second->version);
        $disk->assertMissing($second->directory.'/obsolete.txt');
        $disk->assertMissing($second->directory.'/'.$first->version.'/legacy-version.txt');
        $this->assertSame([], $disk->allDirectories($second->directory));
        $this->assertSame($second->version, trim($disk->get($second->directory.'/'.GenerateFaviconAssets::VERSION_FILE)));
    }

    public function test_saving_settings_builds_versioned_head_manifest_and_root_fallbacks(): void
    {
        Storage::fake('public');
        $sourcePath = $this->putRasterSource();

        // The picture is the only thing given; names and colours follow by themselves.
        $data = app(LoadSiteSettings::class)->execute();
        $data['website']['site_favicon'] = $sourcePath;
        $data['general']['name'] = 'WebApp BN';

        app(SaveSiteSettings::class)->execute($data);

        $faviconSettings = app(FaviconSettings::class);
        $this->assertMatchesRegularExpression('/^[a-f0-9]{16}$/', $faviconSettings->generated_version);

        $home = $this->get('/')->assertOk();
        $home->assertSee('sizes="48x48"', false);
        $home->assertSee('sizes="96x96"', false);
        $home->assertSee('sizes="180x180"', false);
        $home->assertSee('rel="manifest"', false);
        $home->assertSee('name="theme-color" content="#0f172a"', false);
        $home->assertSee('?v='.$faviconSettings->generated_version, false);
        $home->assertSee('/storage/site/branding/favicon/generated/favicon-48x48.png?v='.$faviconSettings->generated_version, false);

        $this->get('/login')
            ->assertOk()
            ->assertSee('sizes="48x48"', false)
            ->assertSee('rel="manifest"', false);

        $this->get('/admin/login')
            ->assertOk()
            ->assertSee('favicon-48x48.png', false);

        $manifest = $this->get('/site.webmanifest')->assertOk();
        $manifest->assertHeader('Content-Type', 'application/manifest+json; charset=UTF-8');
        $manifest->assertJsonPath('id', '/');
        $manifest->assertJsonPath('start_url', '/');
        $manifest->assertJsonPath('scope', '/');
        $manifest->assertJsonPath('short_name', 'WebApp BN');
        $manifest->assertJsonPath('theme_color', '#0f172a');
        $manifest->assertJsonPath('background_color', '#ffffff');
        $manifest->assertJsonPath('icons.0.sizes', '192x192');
        $manifest->assertJsonPath('icons.1.sizes', '512x512');
        $manifest->assertJsonPath('icons.2.purpose', 'maskable');
        $manifest->assertJsonPath('icons.3.purpose', 'maskable');

        $this->get('/favicon.ico')
            ->assertOk()
            ->assertHeader('Content-Type', 'image/x-icon');
        $this->get('/apple-touch-icon.png')
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png');
        $this->get('/apple-touch-icon-precomposed.png')->assertOk();
    }

    public function test_removing_the_source_deletes_the_generated_set(): void
    {
        Storage::fake('public');
        $sourcePath = $this->putRasterSource();
        app(GenerateFaviconAssets::class)->execute($sourcePath);

        $data = app(LoadSiteSettings::class)->execute();
        $data['website']['site_favicon'] = '';

        app(SaveSiteSettings::class)->execute($data);

        $this->assertFalse(Storage::disk('public')->directoryExists(GenerateFaviconAssets::DIRECTORY));
        $this->assertSame('', app(FaviconSettings::class)->generated_version);
    }

    public function test_generator_rejects_paths_outside_managed_public_assets(): void
    {
        Storage::fake('public');
        $this->expectException(InvalidFaviconSource::class);
        $this->expectExceptionMessage('Đường dẫn favicon nguồn không hợp lệ.');

        app(GenerateFaviconAssets::class)->execute('../.env');
    }

    private function putRasterSource(): string
    {
        $path = 'site/branding/favicon/sources/favicon-source.png';
        $upload = UploadedFile::fake()->image('favicon-source.png', 1024, 1024);
        Storage::disk('public')->put($path, file_get_contents($upload->getRealPath()));

        return $path;
    }
}
