// Photographs the first screen of a website on a computer and on a phone, without its cookie bar.
// Called by App\Domain\Media\Actions\ShootWebsite: node scripts/shoot-website.mjs <address> <folder>
import { chromium } from '@playwright/test';
import { join } from 'node:path';

const [, , address, folder] = process.argv;
// The shapes of the catalog: 1200x750 on the card, 480x1100 upright beside it.
const screens = {
    computer: { viewport: { width: 1440, height: 900 } },
    phone: { viewport: { width: 390, height: 894 }, deviceScaleFactor: 2, isMobile: true, hasTouch: true },
};
const overlays = ['cookie', 'consent'].flatMap((word) => [`[id*="${word}" i]`, `[class*="${word}" i]`, `[aria-label*="${word}" i]`])
    .map((selector) => `${selector}:not(html):not(body)`);

const browser = await chromium.launch();

try {
    await Promise.all(Object.entries(screens).map(async ([name, screen]) => {
        const context = await browser.newContext({
            ...screen,
            locale: 'vi-VN',
            // Slides and count-ups stand still, so two shots of one page look the same.
            reducedMotion: 'reduce',
            // Only the trial copies on this computer have a certificate of their own making.
            ignoreHTTPSErrors: new URL(address).hostname.endsWith('.test'),
        });
        const page = await context.newPage();
        const answer = await page.goto(address, { waitUntil: 'load', timeout: 45_000 });

        if (!answer?.ok()) {
            throw new Error(`${address} trả lỗi ${answer?.status()}`);
        }

        await page.addStyleTag({ content: `${overlays.join(',')} { display: none !important; }` });
        await page.evaluate(async () => {
            const seen = [...document.images].filter((image) => image.getBoundingClientRect().top < window.innerHeight);
            await Promise.race([
                Promise.all([document.fonts.ready, ...seen.map((image) => image.decode().catch(() => null))]),
                new Promise((done) => setTimeout(done, 10_000)),
            ]);
        });
        await page.waitForTimeout(800);
        await page.screenshot({ path: join(folder, `${name}.png`) });
    }));
} catch (error) {
    console.error(error.message);
    process.exitCode = 1;
} finally {
    await browser.close();
}
