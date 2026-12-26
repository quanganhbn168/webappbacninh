import { expect, test } from '@playwright/test';

const pages = ['/dich-vu', '/dich-vu/hosting-domain-email', '/kho-giao-dien', '/du-an', '/bang-gia', '/bang-gia/thiet-ke-website', '/bang-gia/landing-cho-sale', '/bang-gia/hosting-ten-mien-email', '/bang-gia/ten-mien-email-ssl','/landing/cho-sale', '/landing/cho-nhom-sale', '/kien-thuc', '/cong-cu', '/lien-he', '/gioi-thieu', '/hop-tac-agency', '/chinh-sach-bao-mat'];

for (const width of [360, 1024, 1361]) {
    test(`no page scrolls sideways or breaks at ${width}px`, async ({ page }) => {
        test.setTimeout(60_000);
        const errors = [];
        page.on('pageerror', (error) => errors.push(error.message));
        await page.setViewportSize({ width, height: 740 });

        for (const path of pages) {
            const response = await page.goto(path);
            expect(response.status(), path).toBe(200);
            await expect(page.locator('h1'), path).toHaveCount(1);
            expect(await page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth), path).toBeLessThanOrEqual(0);
        }
        expect(errors).toEqual([]);
    });
}

test('extra services open their price page, and a plan sends a request that carries its name', async ({ page }) => {
    await page.goto('/bang-gia/thiet-ke-website');
    await page.locator('#mua-them').getByRole('link', { name: /Chăm sóc Website/ }).click();
    await expect(page).toHaveURL(/\/bang-gia\/bao-tri-website$/);

    await page.goto('/dich-vu/hosting-domain-email');
    await page.locator('#mua-them').getByRole('link', { name: /SSL cao cấp/ }).click();
    await expect(page).toHaveURL(/\/bang-gia\/ten-mien-email-ssl#goi-\d+$/);
    const card = page.locator('.price-card', { hasText: 'SSL cao cấp' });
    await expect(card.getByRole('heading')).toBeInViewport();
    const sent = [];
    await page.route('**/lien-he', (route) => {
        sent.push(route.request().postData());
        return route.fulfill({ status: 201, json: { message: 'Cảm ơn' } });
    });
    const dialog = page.locator('#consult-modal');
    await card.getByRole('button', { name: 'Nhận tư vấn' }).click();
    await expect(dialog.locator('.modal-title')).toHaveText('Đăng ký tư vấn: SSL cao cấp');
    await dialog.getByLabel(/Họ và tên/).fill('Khách e2e');
    await dialog.getByLabel(/Số điện thoại/).fill('0912345678');
    await dialog.getByRole('checkbox').check();
    await dialog.getByRole('button', { name: /Gửi yêu cầu/ }).click();
    await expect(dialog).toBeHidden();
    expect(sent).toHaveLength(1);
    expect(sent[0]).toMatch(/name="need"\s+SSL cao cấp\s/);

    // A button that names nothing must not keep the last name.
    await page.getByRole('button', { name: 'Nhận báo giá' }).first().click();
    await expect(dialog.locator('.modal-title')).toHaveText('Đăng ký tư vấn');
    await expect(dialog.locator('[data-lead-need]')).toHaveValue('');
});

test.describe('with a mouse', () => {
    test.use({ viewport: { width: 1361, height: 692 } });

    const top = (page) => page.evaluate(() => window.scrollY);
    const ready = async (page, path) => {
        await page.goto(path);
        await expect(page.locator('html')).toHaveClass(/lenis/);
    };

    test('the wheel and the keyboard move the page, and the header comes back', async ({ page }) => {
        await ready(page, '/bang-gia');
        await page.mouse.move(600, 400);
        await page.mouse.wheel(0, 900);
        await expect.poll(() => top(page)).toBeGreaterThan(850);
        await expect(page.locator('.site-header')).toHaveClass(/is-hidden/);

        await page.mouse.wheel(0, -200);
        await expect(page.locator('.site-header')).not.toHaveClass(/is-hidden/);

        await page.keyboard.press('End');
        await expect.poll(() => page.evaluate(() => Math.round(document.documentElement.scrollHeight - innerHeight - scrollY))).toBeLessThan(3);
    });

    test('a link to a part of the page stops below the header', async ({ page }) => {
        await ready(page, '/hop-tac-agency');
        const link = page.locator('.page-hero a[href^="#"]').first();
        const target = page.locator(await link.getAttribute('href'));
        await link.click();

        await expect.poll(() => target.evaluate((element) => Math.round(element.getBoundingClientRect().top))).toBeLessThan(140);
        await page.waitForTimeout(500);
        expect(await target.evaluate((element) => element.getBoundingClientRect().top)).toBeGreaterThanOrEqual(0);
    });

    test('the button at the bottom brings the page back to the top', async ({ page }) => {
        await ready(page, '/bang-gia');
        await page.evaluate(() => window.scrollTo({ top: 2000, behavior: 'instant' }));
        await page.locator('[data-scroll-top]').click();
        await expect.poll(() => top(page)).toBe(0);
    });
});

test('a phone never downloads the wheel script', async ({ browser }) => {
    const page = await browser.newPage({ viewport: { width: 390, height: 844 }, hasTouch: true, isMobile: true });
    const scripts = [];
    page.on('request', (request) => scripts.push(request.url()));
    await page.goto('/bang-gia', { waitUntil: 'networkidle' });

    expect(scripts.some((url) => url.includes('/assets/site-'))).toBe(true);
    expect(scripts.filter((url) => url.includes('lenis'))).toEqual([]);
    await page.close();
});
