import { expect, test } from '@playwright/test';

const item = (page, name) => page.locator('.site-nav .nav-item', { has: page.locator('.site-nav__text', { hasText: name }) });

for (const width of [1200, 1920]) {
    test(`at ${width}px a panel opens under the mouse, on screen, and its links work`, async ({ page }) => {
        await page.setViewportSize({ width, height: 720 });
        await page.goto('/');

        for (const name of ['Dịch vụ', 'Kho giao diện', 'Bảng giá']) {
            const panel = item(page, name).locator('.site-mega');
            await expect(panel).toBeHidden();
            await item(page, name).locator('.nav-link').hover();
            await expect(panel).toBeVisible();

            const box = await panel.boundingBox();
            expect(box.x, name).toBeGreaterThanOrEqual(0);
            expect(box.x + box.width, name).toBeLessThanOrEqual(width);
            expect(box.y + box.height, name).toBeLessThanOrEqual(720);
        }

        // Six lists beside each other: each one is a single column, or its names break into pieces.
        await item(page, 'Dịch vụ').locator('.nav-link').hover();
        for (const column of await item(page, 'Dịch vụ').locator('.site-mega__column').all()) {
            const left = await column.locator('.site-mega__link').evaluateAll((links) => links.map((link) => Math.round(link.getBoundingClientRect().left)));
            expect(new Set(left).size, await column.locator('.site-mega__heading').innerText()).toBe(1);
        }

        await item(page, 'Bảng giá').locator('.nav-link').hover();
        await item(page, 'Bảng giá').locator('.site-mega__link', { hasText: 'Giá chăm sóc website' }).click();
        await expect(page).toHaveURL(/\/bang-gia#cham-soc-website$/);
        await expect(page.locator('section#cham-soc-website h2')).toBeInViewport();
        await expect(item(page, 'Bảng giá').locator('.nav-link')).toHaveClass(/active/);
    });
}

test('the keyboard opens a panel from its arrow and closes it again', async ({ page }) => {
    await page.setViewportSize({ width: 1366, height: 768 });
    await page.goto('/');
    const toggle = item(page, 'Dịch vụ').locator('.site-nav__toggle');

    await toggle.focus();
    await page.keyboard.press('Enter');
    await expect(toggle).toHaveAttribute('aria-expanded', 'true');
    await expect(item(page, 'Dịch vụ').locator('.site-mega')).toBeVisible();
    await page.keyboard.press('Escape');
    await expect(toggle).toHaveAttribute('aria-expanded', 'false');
});

test.describe('on a phone', () => {
    test.use({ viewport: { width: 360, height: 700 }, hasTouch: true, isMobile: true });

    test('the whole row opens its list, one at a time, and stays on screen', async ({ page }) => {
        await page.goto('/');
        await page.locator('.site-header__open').tap();
        await expect(page.locator('#site-nav')).toHaveClass(/show/);

        await item(page, 'Dịch vụ').locator('.nav-link').tap();
        await expect(item(page, 'Dịch vụ').locator('.site-mega')).toBeVisible();
        expect(new URL(page.url()).pathname).toBe('/');

        await item(page, 'Bảng giá').locator('.nav-link').tap();
        await expect(item(page, 'Bảng giá').locator('.site-mega')).toBeVisible();
        await expect(item(page, 'Dịch vụ').locator('.site-mega')).toBeHidden();
        await expect(item(page, 'Bảng giá').locator('.nav-link')).toBeInViewport({ ratio: 1 });

        await item(page, 'Bảng giá').locator('.nav-link').tap();
        await expect(item(page, 'Bảng giá').locator('.site-mega')).toBeHidden();

        await item(page, 'Bảng giá').locator('.nav-link').tap();
        await item(page, 'Bảng giá').locator('.site-mega__foot .link-arrow').tap();
        await expect(page).toHaveURL(/\/bang-gia$/);
    });
});
