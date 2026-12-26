import { execFileSync } from 'node:child_process';
import { randomUUID } from 'node:crypto';
import { expect, test } from '@playwright/test';

// The comparison of a price group: typed in the admin, read on the price page of the group.
const password = randomUUID();
const email = 'price-e2e@example.org';
const shots = process.env.E2E_SHOTS;

const data = (...args) => {
    const output = execFileSync('php', ['tests/e2e/price-data.php', ...args], {
        encoding: 'utf8',
        env: { ...process.env, DB_DATABASE: 'webappbacninh_test', APP_ENV: 'testing' },
    });
    expect(output).toBe('ok');
};

test.beforeAll(() => data('create', email, password));
test.afterAll(() => data('delete', email));

test('a table pasted from an AI shows on the price page', async ({ page, context }) => {
    await context.grantPermissions(['clipboard-read', 'clipboard-write']);
    await page.setViewportSize({ width: 1366, height: 900 });
    await page.goto('/admin/login');
    const known = () => page.locator('form').first().evaluate((form) => {
        const state = window.Livewire?.find(form.closest('[wire\\:id]').getAttribute('wire:id'))?.get('data');
        return [state?.email, state?.password];
    });
    await expect(async () => {
        await page.locator('input[type="email"]').fill(email);
        await page.locator('input[type="password"]').fill(password);
        expect(await known()).toEqual([email, password]);
    }).toPass({ timeout: 5000 });
    await page.locator('form button[type="submit"]').click();
    await expect(page).toHaveURL(/\/admin(\?.*)?$/);

    await page.goto('/admin/pricing-groups');
    await page.locator('tr', { hasText: 'Nhóm thử e2e' }).getByRole('button', { name: /Chỉnh sửa|Sửa/ }).click();
    const dialog = page.getByRole('dialog');
    // Out: the request holds the plans of this group and the head of the table to fill in.
    await dialog.getByRole('button', { name: 'Chép yêu cầu cho AI' }).click();
    await expect(page.getByText('Đã chép. Dán vào khung chat của AI.')).toBeVisible();
    const request = await page.evaluate(() => navigator.clipboard.readText());
    expect(request).toContain('- Gói nhỏ e2e: 100.000đ');
    expect(request).toContain('| So sánh | Gói nhỏ e2e | Gói lớn e2e |');

    // Back: a wrong column is named, the right table is shown before saving.
    const box = dialog.getByRole('textbox', { name: 'Bảng so sánh' });
    await box.fill('| So sánh | Gói lạ |\n|---|---|\n| Trực đêm | Có |');
    await expect(dialog.locator('[data-comparison-problems]')).toContainText('Cột "Gói lạ" không trùng tên gói nào');
    await box.fill('Bảng đây ạ:\n\n| So sánh | Gói nhỏ e2e | Gói lớn e2e |\n|---|---|---|\n| Có người trực đêm | Tới 22 giờ | ✅ |\n| Đổi giao diện | ❌ | Có |');
    await expect(dialog.locator('[data-comparison-preview] tbody tr')).toHaveCount(3);
    if (shots) {
        await dialog.locator('[data-comparison-preview]').scrollIntoViewIfNeeded();
        await page.screenshot({ path: `${shots}/quan-tri-so-sanh.png` });
    }
    await dialog.getByRole('button', { name: /^Lưu/ }).click();
    await expect(dialog).toBeHidden();

    await page.goto('/bang-gia');
    await page.locator('main').getByRole('link', { name: /Nhóm thử e2e/ }).click();
    await expect(page).toHaveURL(/\/bang-gia\/nhom-thu-e2e$/);
    const row = page.locator('.compare-table tr', { hasText: 'Có người trực đêm' });
    await expect(row.locator('td').nth(0)).toHaveText('Tới 22 giờ');
    await expect(row.locator('td').nth(1).locator('svg, .icon')).toBeVisible();
});
