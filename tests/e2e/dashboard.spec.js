import { execFileSync } from 'node:child_process';
import { randomUUID } from 'node:crypto';
import { expect, test } from '@playwright/test';

// The admin dashboard: three tabs, each with its own blocks, kept in the address, nothing wider than a phone.
const password = randomUUID();
const shots = process.env.E2E_SHOTS;

const data = (...args) => {
    const output = execFileSync('php', ['tests/e2e/dashboard-data.php', ...args], {
        encoding: 'utf8',
        env: { ...process.env, DB_DATABASE: 'webappbacninh_test', APP_ENV: 'testing' },
    });
    // Laravel reports an exception and may still exit with 0.
    expect(output).toBe('ok');
};

test.beforeAll(() => data('create', password));
test.afterAll(() => data('delete'));

const login = async (page) => {
    await page.goto('/admin/login');
    // The machine types within a few milliseconds, sometimes before the form listens: the words then show
    // in the box, but the form says the password is missing. Send only once the form itself has them.
    const known = () => page.locator('form').first().evaluate((form) => {
        const data = window.Livewire?.find(form.closest('[wire\\:id]').getAttribute('wire:id'))?.get('data');
        return [data?.email, data?.password];
    });
    await expect(async () => {
        await page.locator('input[type="email"]').fill('dashboard-e2e@example.org');
        await page.locator('input[type="password"]').fill(password);
        expect(await known()).toEqual(['dashboard-e2e@example.org', password]);
    }).toPass({ timeout: 5000 });
    await page.locator('form button[type="submit"]').click();
    await expect(page).toHaveURL(/\/admin(\?.*)?$/);
};

const heading = (page, text) => page.locator('main').getByRole('heading', { name: text, exact: true });

for (const [device, viewport] of Object.entries({ desktop: { width: 1366, height: 900 }, mobile: { width: 390, height: 844 } })) {
    test(`tabs switch, stay after a reload and fit the screen (${device})`, async ({ page }) => {
        await page.setViewportSize(viewport);
        await login(page);
        const tabs = page.locator('main').getByRole('tab');
        // Blocks load when they come into view, so go down the page and back before looking at it.
        const loadAll = async () => {
            await page.mouse.move(viewport.width / 2, viewport.height / 2);
            for (let step = 0; step < 12; step++) {
                await page.mouse.wheel(0, 400);
                await page.waitForTimeout(150);
                await page.waitForLoadState('networkidle');
            }
            await page.mouse.wheel(0, -10_000);
            await page.waitForTimeout(150);
        };
        const open = async (name, first) => {
            await tabs.filter({ hasText: name }).click();
            await expect(tabs.filter({ hasText: name })).toHaveAttribute('aria-selected', 'true');
            await loadAll();
            await expect(heading(page, first)).toBeVisible();
        };
        const fits = async (name) => {
            await loadAll();
            // The admin layout clips what is too wide, so the page width says nothing: look for elements
            // past the right edge, except inside a box that scrolls or cuts its own content.
            const cut = await page.locator('main *').evaluateAll((elements) => elements.filter((element) => {
                if (element.getBoundingClientRect().right <= document.documentElement.clientWidth + 1) {
                    return false;
                }
                for (let box = element.parentElement; box && box.tagName !== 'MAIN'; box = box.parentElement) {
                    if (getComputedStyle(box).overflowX !== 'visible') {
                        return false;
                    }
                }
                return true;
            }).map((element) => `${element.tagName} ${element.className}`));
            expect(cut, `${name} is wider than the screen`).toEqual([]);
            if (shots) {
                await page.screenshot({ path: `${shots}/dashboard-${name}-${device}.png`, fullPage: true });
            }
        };

        await expect(tabs).toHaveText(['Tổng quan', 'Truy cập', 'Google Tìm kiếm']);
        await expect(heading(page, 'Việc cần xử lý')).toBeVisible();
        await expect(heading(page, 'Khách đang chờ gọi lại')).toBeVisible();
        await fits('tong-quan');

        await open('Truy cập', 'Truy cập website');
        await expect(page).toHaveURL(/[?&]tab=truy-cap/);
        await expect(heading(page, 'Việc cần xử lý')).toHaveCount(0);
        await page.reload();
        await loadAll();
        await expect(heading(page, 'Truy cập website')).toBeVisible();
        await fits('truy-cap');

        if (process.env.E2E_FIGURES) {
            await open('Google Tìm kiếm', 'Cơ hội lên top (vị trí 8 – 20)');
            await fits('google');
        }
    });
}

test('a card opens the list with only the matching requests', async ({ page }) => {
    await login(page);
    await page.locator('main').getByRole('link', { name: /Khách chưa liên hệ lại/ }).click();

    const rows = page.locator('main table tbody');
    await expect(rows).toContainText('Nguyễn Văn An');
    await expect(rows).toContainText('Trần Thị Bình');
    await expect(rows).not.toContainText('Lê Văn Cường');
});
