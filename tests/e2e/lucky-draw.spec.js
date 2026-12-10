import { readFile } from 'node:fs/promises';
import { expect, test } from '@playwright/test';

// The draw runs in the browser only: pasted people, prizes, no one wins twice, survives a reload, results go out as a file.
const people = [
    'Mã\tHọ tên\tĐơn vị',
    'NV01\tNguyễn Văn An\tKinh doanh',
    'NV02\tTrần Thị Bình\tKế toán',
    'NV03\tLê Văn Cường\tKỹ thuật',
    'NV04\tPhạm Thị Dung\tNhân sự',
    'NV05\tHoàng Văn Em\tKinh doanh',
    'NV05\tHoàng Văn Em\tKinh doanh',
    'NV06\tĐỗ Thị Giang\tTruyền thông',
].join('\n');

const shots = process.env.E2E_SHOTS;

test.use({ viewport: { width: 1366, height: 900 } });

test('draws each person once, keeps the results, gives them out', async ({ page }) => {
    await page.emulateMedia({ reducedMotion: 'reduce' });
    await page.goto('/tools/quay-so-trung-thuong');

    const stage = page.locator('[data-stage]');
    const draw = stage.locator('[data-action="draw"]');
    const prize = stage.locator('[data-prize-select]');
    const winners = stage.locator('[data-winners] li');

    await page.locator('[data-field="people"]').fill(people);
    await expect(page.locator('[data-people-count]')).toHaveText('6 người');

    await page.locator('[data-field="title"]').fill('Tất niên THT 2026');
    await expect(stage.locator('[data-title]')).toHaveText('Tất niên THT 2026');

    // Giải nhì has two places: two different winners, then the button stops.
    await prize.selectOption({ label: 'Giải nhì (0/2)' });
    await draw.click();
    await expect(winners).toHaveCount(1);
    await draw.click();
    await expect(winners).toHaveCount(2);
    await expect(draw).toBeDisabled();
    await expect(stage.locator('[data-prize-left]')).toHaveText('Đã đủ giải');
    if (shots) {
        await page.screenshot({ path: `${shots}/lucky-draw-desktop.png`, fullPage: true });
    }
    const firstTwo = await winners.locator('[data-winner-text]').allTextContents();
    expect(new Set(firstTwo).size).toBe(2);

    // A reload during the party keeps everything.
    await page.reload();
    await expect(page.locator('[data-field="title"]')).toHaveValue('Tất niên THT 2026');
    await expect(prize.locator('option:checked')).toHaveText('Giải nhì (2/2)');
    await expect(winners.locator('[data-winner-text]')).toHaveText(firstTwo);

    // Not in the room: the place opens again and that person is out of the draw.
    await winners.first().locator('[data-action="absent"]').click();
    await expect(winners).toHaveCount(1);
    await draw.click();
    await expect(winners).toHaveCount(2);
    const afterAbsent = await winners.locator('[data-winner-text]').allTextContents();
    expect(afterAbsent).not.toContain(firstTwo[0]);

    // Giải khuyến khích (5 places) takes the three left, then nobody is left to draw.
    await prize.selectOption({ label: 'Giải khuyến khích (0/5)' });
    for (let i = 1; i <= 3; i++) {
        await draw.click();
        await expect(winners).toHaveCount(i);
    }
    await expect(draw).toBeDisabled();
    const everyone = [...afterAbsent, ...await winners.locator('[data-winner-text]').allTextContents()];
    expect(new Set(everyone).size).toBe(5);
    expect(everyone).not.toContain(firstTwo[0]);

    // The file lists every winner, by prize.
    const [download] = await Promise.all([page.waitForEvent('download'), page.locator('[data-action="export"]').click()]);
    const csv = await readFile(await download.path(), 'utf8');
    expect(csv.split('\r\n')).toHaveLength(6);
    expect(csv).toContain('"Giải","Mã","Họ tên","Đơn vị","Thời gian"');
    expect(csv).toContain('"Giải nhì"');

    // Starting over takes two presses.
    const reset = page.locator('[data-action="reset"]');
    await reset.click();
    await expect(winners).toHaveCount(3);
    await reset.click();
    await expect(winners).toHaveCount(0);
    await expect(draw).toBeEnabled();

    const overflow = await page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);
    expect(overflow).toBeLessThanOrEqual(0);
});

test('fits a phone', async ({ page }) => {
    await page.setViewportSize({ width: 390, height: 844 });
    await page.goto('/tools/quay-so-trung-thuong');
    await expect(page.locator('[data-stage] [data-action="draw"]')).toBeVisible();
    if (shots) {
        await page.screenshot({ path: `${shots}/lucky-draw-mobile.png`, fullPage: true });
    }
    const overflow = await page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);
    expect(overflow).toBeLessThanOrEqual(0);
});
