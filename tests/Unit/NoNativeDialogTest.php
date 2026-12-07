<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

class NoNativeDialogTest extends TestCase
{
    /** The browser's own boxes look foreign: the admin confirms in Filament windows, the site in its own notices. */
    public function test_no_page_uses_the_browsers_alert_confirm_or_prompt(): void
    {
        $root = dirname(__DIR__, 2);
        $found = [];

        foreach (['app', 'resources'] as $folder) {
            foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root.'/'.$folder, RecursiveDirectoryIterator::SKIP_DOTS)) as $file) {
                if (! preg_match('/\.(php|js|mjs)$/', $file->getFilename())) {
                    continue;
                }

                // A call on its own or on window; "->confirm(" and ".confirm(" of other objects are fine.
                if (preg_match('/wire:confirm|(?<![\w>.$:])(?<!function )(?:window\.)?(?:alert|confirm|prompt)\(/', (string) file_get_contents($file->getPathname()), $match)) {
                    $found[] = str_replace($root.DIRECTORY_SEPARATOR, '', $file->getPathname()).': '.$match[0];
                }
            }
        }

        $this->assertSame([], $found);
    }
}
