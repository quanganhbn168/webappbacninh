import { expect, test } from '@playwright/test';

const shots = process.env.E2E_SHOTS;
const viewports = {
    desktop: { width: 1366, height: 900 },
    mobile: { width: 390, height: 844 },
};

for (const [name, viewport] of Object.entries(viewports)) {
    test.describe(`home ${name}`, () => {
        test.use({ viewport });

        test('has the seven blocks and no sideways scroll', async ({ page }) => {
            await page.goto('/');

            for (const id of ['noi-dau', 'dich-vu', 'du-an', 'kho-giao-dien', 'bang-gia', 'soi-loi-web']) {
                await expect(page.locator(`section#${id}`)).toBeVisible();
            }
            await expect(page.locator('h1')).toHaveCount(1);
            await expect(page.locator('section#dich-vu article')).toHaveCount(3);

            const overflow = await page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);
            expect(overflow).toBeLessThanOrEqual(0);

            if (shots) {
                await page.waitForLoadState('networkidle');
                // Lazy images load as they scroll into view.
                await page.evaluate(async () => {
                    for (let y = 0; y < document.body.scrollHeight; y += 600) {
                        window.scrollTo({ top: y, behavior: 'instant' });
                        await new Promise((resolve) => setTimeout(resolve, 120));
                    }
                    window.scrollTo({ top: 0, behavior: 'instant' });
                });
                await page.waitForTimeout(500);
                await page.screenshot({ path: `${shots}/home-${name}-top.png` });
                await page.screenshot({ path: `${shots}/home-${name}-full.png`, fullPage: true });
                for (const id of ['noi-dau', 'dich-vu', 'du-an', 'kho-giao-dien', 'bang-gia', 'soi-loi-web']) {
                    await page.locator(`section#${id}`).screenshot({ path: `${shots}/home-${name}-${id}.png` });
                }
            }
        });

        test('theme and price tabs switch', async ({ page }) => {
            await page.goto('/');

            const themeTabs = page.locator('section#kho-giao-dien [role="tab"]');
            await expect(themeTabs).toHaveCount(3);
            await themeTabs.nth(1).click();
            await expect(page.locator('section#kho-giao-dien .tab-pane.active')).toBeVisible();
            await expect(themeTabs.nth(1)).toHaveAttribute('aria-selected', 'true');

            const priceTabs = page.locator('section#bang-gia [role="tab"]');
            await expect(priceTabs).toHaveCount(2);
            await expect(page.locator('section#bang-gia .tab-pane.active')).toContainText('600.000đ');
            await priceTabs.nth(1).click();
            await expect(page.locator('section#bang-gia .tab-pane.active')).toContainText('22.000.000đ');
        });

        test('the free check form sends with three fields', async ({ page }) => {
            await page.goto('/');

            const form = page.locator('section#soi-loi-web form');
            await form.getByLabel('Đường dẫn website').fill('e2e.example');
            await form.getByLabel('Số điện thoại / Zalo nhận video').fill('0912345678');
            await form.getByLabel('Nhu cầu chính').selectOption('Làm mới website');
            await form.getByRole('button', { name: /Nhận video phân tích/ }).click();

            await expect(form.locator('[data-lead-status]')).toContainText('Cảm ơn');
        });
    });
}
